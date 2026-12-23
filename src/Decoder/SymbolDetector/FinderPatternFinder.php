<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Decoder\ImageReader\BinaryImage;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;

/**
 * Finds the three finder patterns of a symbol (ISO/IEC 18004:2015 §6.3.3): seen through their center, in any
 * direction, they are runs of dark, light, dark, light, dark modules in the ratio 1:1:3:1:1.
 *
 * Each row of the image is scanned for this ratio, each candidate is checked across its column, then its row again
 * to center it. The candidates found on several rows are kept, and the three that best form the corners of
 * a square (two equal sides and a right angle), with similar module sizes, are the finder patterns.
 *
 * @internal
 */
final class FinderPatternFinder
{
    /** Tolerance on the size of each run, as a fraction of the module size */
    private const MAX_VARIANCE = 0.7;
    /** Smallest ratio of the center run to the mean of the four others (3 in theory) */
    private const MIN_CENTER_RATIO = 2.0;
    /** Largest ratio of the length of a pattern across its column to its length across its row, and conversely */
    private const MAX_ASPECT_RATIO = 2.0;
    private const MAX_CANDIDATES = 12;
    /** Tolerance on the shape of the triangle of the three patterns: perspective turns its right angle into any angle */
    private const MAX_SHAPE_ERROR = 0.7;
    private const MAX_MODULE_SIZE_ERROR = 0.5;
    /** Smallest distance between two finder pattern centers, in modules (version 1) */
    private const MIN_DISTANCE = 14;
    /** Number of triples of patterns returned, best first */
    private const MAX_TRIPLES = 3;

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self($logger);
    }

    private function __construct(private readonly ?IOLoggerInterface $logger = null)
    {
    }

    private function __clone()
    {
    }

    /**
     * @return list<array{FinderPattern, FinderPattern, FinderPattern}> the top left, top right and bottom left finder
     *     patterns, as the symbol is read (not as the image is oriented): the triples that best form the corners of a
     *     symbol, best first, empty if there is none
     */
    public function find(BinaryImage $image): array
    {
        $candidates = [];
        for ($y = 0; $y < $image->height(); $y++) {
            foreach ($this->rowCandidates($image, $y) as [$x, $horizontalTotal]) {
                $candidate = $this->crossCheck($image, $x, $y, $horizontalTotal);
                if ($candidate !== null) {
                    $candidates = $this->addCandidate($candidates, ...$candidate);
                }
            }
        }
        $this->logger?->output(
            count($candidates) . ' finder pattern candidates: ' . implode(
                ', ',
                array_map(fn(FinderPattern $c): string => $c->center() . ' x' . $c->count(), $candidates)
            ),
            ['class' => self::class]
        );

        return array_map(
            fn(array $patterns): array => $this->order(...$patterns),
            $this->selectPatterns($candidates)
        );
    }

    /**
     * @return list<array{float, int}> center abscissa of the 1:1:3:1:1 sequences of the row, and their length
     */
    private function rowCandidates(BinaryImage $image, int $y): array
    {
        $runs = [];
        $start = 0;
        $width = $image->width();
        for ($x = 1; $x <= $width; $x++) {
            if ($x === $width || $image->isDark($x, $y) !== $image->isDark($start, $y)) {
                $runs[] = [$start, $x - $start, $image->isDark($start, $y)];
                $start = $x;
            }
        }

        $candidates = [];
        for ($i = 0; $i + 4 < count($runs); $i++) {
            if (!$runs[$i][2]) {
                continue;
            }
            $counts = array_map(fn(array $run): int => $run[1], array_slice($runs, $i, 5));
            if ($this->hasFinderRatio($counts)) {
                $candidates[] = [$runs[$i + 2][0] + $runs[$i + 2][1] / 2, (int) array_sum($counts)];
            }
        }

        return $candidates;
    }

    /**
     * Checks the candidate across its column, then across its row again, to center it.
     *
     * @return array{Point, float}|null center and module size of the pattern, null if it is not one
     */
    private function crossCheck(BinaryImage $image, float $x, int $y, int $horizontalTotal): ?array
    {
        $vertical = $this->runsThrough($image, (int) $x, $y, ScanDirection::DOWN, $horizontalTotal);
        if ($vertical === null) {
            return null;
        }
        [$centerY, $verticalTotal] = $vertical;

        $horizontal = $this->runsThrough($image, (int) $x, (int) $centerY, ScanDirection::RIGHT, $horizontalTotal);
        if ($horizontal === null) {
            return null;
        }
        [$centerX, $horizontalTotal] = $horizontal;

        return [new Point($centerX, $centerY), ($horizontalTotal + $verticalTotal) / 14];
    }

    /**
     * Measures the five runs through ($x, $y) along $direction, the center run being dark.
     *
     * @param int $expectedTotal length of the five runs in the other direction
     * @return array{float, int}|null coordinate of the center of the dark center run along the direction, and
     *     length of the five runs, null if they do not have the ratio of a finder pattern
     */
    private function runsThrough(
        BinaryImage $image,
        int $x,
        int $y,
        ScanDirection $direction,
        int $expectedTotal
    ): ?array {
        if (!$image->isDark($x, $y)) {
            return null;
        }
        // in perspective, the modules are foreshortened along the direction of the tilt: the pattern can be up to
        // MAX_ASPECT_RATIO times as long in one direction as in the other
        $maxTotal = self::MAX_ASPECT_RATIO * $expectedTotal;
        $before = $this->runLengths($image, $x, $y, $direction->opposite(), (int) ceil($maxTotal));
        $after = $this->runLengths($image, $x, $y, $direction, (int) ceil($maxTotal));
        if ($before === null || $after === null) {
            return null;
        }

        $counts = [$before[2], $before[1], $before[0] + $after[0] - 1, $after[1], $after[2]];
        $total = (int) array_sum($counts);
        if (!$this->hasFinderRatio($counts) || $total > $maxTotal || $total * self::MAX_ASPECT_RATIO < $expectedTotal) {
            return null;
        }

        // the center run covers before[0] - 1 pixels before ($x, $y) and after[0] - 1 pixels after it: its center is
        // half their difference away from the center of the pixel ($x, $y), in either direction
        $step = $direction->dx() + $direction->dy();
        $center = $direction->coordinate($x, $y) + 0.5 + $step * ($after[0] - $before[0]) / 2;

        return [$center, $total];
    }

    /**
     * @return array{int, int, int}|null lengths of the dark, light and dark runs from ($x, $y), the first one
     *     including ($x, $y); null if a run is longer than $maxRun
     */
    private function runLengths(
        BinaryImage $image,
        int $x,
        int $y,
        ScanDirection $direction,
        int $maxRun
    ): ?array {
        $dx = $direction->dx();
        $dy = $direction->dy();
        $lengths = [0, 0, 0];
        $maxLength = max($image->width(), $image->height());
        foreach ([true, false, true] as $index => $dark) {
            while ($lengths[$index] < $maxLength && $image->isDark($x, $y) === $dark) {
                $lengths[$index]++;
                $x += $dx;
                $y += $dy;
                if ($lengths[$index] > $maxRun) {
                    return null;
                }
                // the outer dark run may end with the image: pixels outside the image are light
            }
            if ($lengths[$index] === 0) {
                return null;
            }
        }

        return $lengths;
    }

    /**
     * @param list<int> $counts lengths of five runs
     */
    private function hasFinderRatio(array $counts): bool
    {
        $total = array_sum($counts);
        if ($total < 7 || in_array(0, $counts, true)) {
            return false;
        }
        $moduleSize = $total / 7;
        $maxVariance = $moduleSize * self::MAX_VARIANCE;

        // the center run is 3 times as long as the others: an alignment pattern (1:1:1:1:1) is within the tolerance on
        // each run, not within this one
        $others = ($counts[0] + $counts[1] + $counts[3] + $counts[4]) / 4;

        return abs($moduleSize - $counts[0]) < $maxVariance
            && abs($moduleSize - $counts[1]) < $maxVariance
            && abs(3 * $moduleSize - $counts[2]) < 3 * $maxVariance
            && abs($moduleSize - $counts[3]) < $maxVariance
            && abs($moduleSize - $counts[4]) < $maxVariance
            && $counts[2] >= self::MIN_CENTER_RATIO * $others;
    }

    /**
     * @param list<FinderPattern> $candidates
     * @return list<FinderPattern>
     */
    private function addCandidate(array $candidates, Point $center, float $moduleSize): array
    {
        foreach ($candidates as $index => $candidate) {
            if ($candidate->isNear($center, $moduleSize)) {
                $candidates[$index] = $candidate->combine($center, $moduleSize);

                return $candidates;
            }
        }
        $candidates[] = new FinderPattern($center, $moduleSize);

        return $candidates;
    }

    /**
     * @param list<FinderPattern> $candidates
     * @return list<array{FinderPattern, FinderPattern, FinderPattern}> best first
     */
    private function selectPatterns(array $candidates): array
    {
        $confirmed = array_values(array_filter($candidates, fn(FinderPattern $c): bool => $c->count() >= 2));
        if (count($confirmed) >= 3) {
            $candidates = $confirmed;
        }
        usort($candidates, fn(FinderPattern $a, FinderPattern $b): int => $b->count() <=> $a->count());
        $candidates = array_slice($candidates, 0, self::MAX_CANDIDATES);

        $triples = [];
        $numCandidates = count($candidates);
        for ($i = 0; $i < $numCandidates; $i++) {
            for ($j = $i + 1; $j < $numCandidates; $j++) {
                for ($k = $j + 1; $k < $numCandidates; $k++) {
                    $score = $this->score($candidates[$i], $candidates[$j], $candidates[$k]);
                    if ($score !== null) {
                        $triples[] = [$score, [$candidates[$i], $candidates[$j], $candidates[$k]]];
                    }
                }
            }
        }

        usort($triples, fn(array $a, array $b): int => $a[0] <=> $b[0]);

        return array_map(fn(array $triple): array => $triple[1], array_slice($triples, 0, self::MAX_TRIPLES));
    }

    /**
     * The sides of the triangle are measured in modules, each with the module sizes of its two ends: in perspective,
     * the modules of the nearest pattern look larger, and its sides with the two others still measure the same number
     * of modules.
     *
     * @return float|null how far the three patterns are from the corners of a symbol (0: exactly), null if too far
     */
    private function score(FinderPattern $a, FinderPattern $b, FinderPattern $c): ?float
    {
        $moduleSize = ($a->moduleSize() + $b->moduleSize() + $c->moduleSize()) / 3;
        $moduleSizeError = max(
            abs($a->moduleSize() - $moduleSize),
            abs($b->moduleSize() - $moduleSize),
            abs($c->moduleSize() - $moduleSize)
        ) / $moduleSize;

        $sides = [self::moduleDistance($a, $b), self::moduleDistance($b, $c), self::moduleDistance($a, $c)];
        sort($sides);
        [$short, $middle, $long] = $sides;
        // the module size is measured along the image axes: up to √2 times too large when the symbol is rotated
        if ($short < self::MIN_DISTANCE * 0.8 / M_SQRT2) {
            return null;
        }
        $shapeError = abs($short - $middle) / $middle + abs($long - hypot($short, $middle)) / $long;

        if ($moduleSizeError > self::MAX_MODULE_SIZE_ERROR || $shapeError > self::MAX_SHAPE_ERROR) {
            return null;
        }

        return $moduleSizeError + $shapeError;
    }

    /**
     * The top left pattern is the one opposite the longest side. The two others are ordered so that, from the top
     * left one, the top right one is at a right angle clockwise from the bottom left one (the image y axis points
     * down): this also gives the orientation of the symbol.
     *
     * @return array{FinderPattern, FinderPattern, FinderPattern}
     */
    private function order(FinderPattern $a, FinderPattern $b, FinderPattern $c): array
    {
        $ab = self::moduleDistance($a, $b);
        $bc = self::moduleDistance($b, $c);
        $ac = self::moduleDistance($a, $c);
        [$topLeft, $p, $q] = match (true) {
            $bc >= $ab && $bc >= $ac => [$a, $b, $c],
            $ac >= $ab && $ac >= $bc => [$b, $a, $c],
            default => [$c, $a, $b],
        };

        $toP = $p->center()->minus($topLeft->center());
        $toQ = $q->center()->minus($topLeft->center());

        return $toP->crossProduct($toQ) > 0 ? [$topLeft, $p, $q] : [$topLeft, $q, $p];
    }

    /**
     * @return float the distance between the centers of the patterns, in modules of their mean size
     */
    private static function moduleDistance(FinderPattern $a, FinderPattern $b): float
    {
        return $a->distance($b) * 2 / ($a->moduleSize() + $b->moduleSize());
    }
}
