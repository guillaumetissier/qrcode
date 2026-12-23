<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Decoder\ImageReader\BinaryImage;

/**
 * Finds an alignment pattern (ISO/IEC 18004:2015 §6.3.6) near the place where it is expected: 5 x 5 modules, a dark
 * ring, a light ring and a dark center module. Through its center, in any direction, its inner modules are light,
 * dark, light runs of one module each, between two dark runs (which may continue into the dark modules around it).
 *
 * @internal
 */
final class AlignmentPatternFinder
{
    /** Tolerance on the size of each inner run, as a fraction of the module size */
    private const MAX_VARIANCE = 0.6;
    /** Number of points checked on each ring around the center */
    private const RING_POINTS = 8;
    /** Distance from the center of the points checked in the light ring, in modules */
    private const LIGHT_RING = 1.2;
    /** Distance from the center of the points checked in the dark ring, in modules */
    private const DARK_RING = 2.15;
    /** Number of points of the rings that may have the wrong color (blur, noise) */
    private const MAX_RING_MISSES = 2;
    /** Side of the pattern, in modules, when its modules are twice as large as expected */
    private const MAX_PATTERN_SIZE = 10;
    /** Number of patterns returned, closest to the expected center first */
    private const MAX_RESULTS = 3;

    public static function create(): self
    {
        return new self();
    }

    private function __construct()
    {
    }

    private function __clone()
    {
    }

    /**
     * Random data modules sometimes look like an alignment pattern: the patterns found are only candidates, which the
     * decoding of the symbol confirms or not.
     *
     * @param Point $expected where the center of the pattern should be
     * @param float $moduleSize expected module size, in pixels
     * @param float $radius half side of the square area searched around $expected, in pixels
     * @return list<Point> the centers of the patterns found, closest to $expected first
     */
    public function find(BinaryImage $image, Point $expected, float $moduleSize, float $radius): array
    {
        // the rows are read a little beyond the area, for the runs of a pattern at its edge
        $beyond = self::MAX_PATTERN_SIZE * $moduleSize;
        $left = max(0, (int) floor($expected->x() - $radius - $beyond));
        $right = min($image->width() - 1, (int) ceil($expected->x() + $radius + $beyond));
        $top = max(0, (int) floor($expected->y() - $radius));
        $bottom = min($image->height() - 1, (int) ceil($expected->y() + $radius));

        $centers = [];
        for ($y = $top; $y <= $bottom; $y++) {
            foreach ($this->rowCandidates($image, $y, $left, $right, $moduleSize) as $x) {
                $center = $this->crossCheck($image, $x, $y, $moduleSize);
                if ($center === null || abs($center->x() - $expected->x()) > $radius) {
                    continue;
                }
                // a pattern is crossed by several rows: keep it once
                $known = array_filter($centers, fn(Point $known): bool => $known->distance($center) < $moduleSize);
                if ($known === []) {
                    $centers[] = $center;
                }
            }
        }
        usort($centers, fn(Point $a, Point $b): int => $a->distance($expected) <=> $b->distance($expected));

        return array_slice($centers, 0, self::MAX_RESULTS);
    }

    /**
     * @return list<int> abscissas of the dark runs of the row that are the center of a light, dark, light sequence
     */
    private function rowCandidates(BinaryImage $image, int $y, int $left, int $right, float $moduleSize): array
    {
        $runs = [];
        $start = $left;
        for ($x = $left + 1; $x <= $right + 1; $x++) {
            if ($x > $right || $image->isDark($x, $y) !== $image->isDark($start, $y)) {
                $runs[] = [$start, $x - $start, $image->isDark($start, $y)];
                $start = $x;
            }
        }

        $candidates = [];
        // a dark center run with a light run on each side, and dark runs beyond them
        for ($i = 2; $i + 2 < count($runs); $i++) {
            if ($runs[$i][2] && $this->hasInnerRatio([$runs[$i - 1][1], $runs[$i][1], $runs[$i + 1][1]], $moduleSize)) {
                $candidates[] = $runs[$i][0] + intdiv($runs[$i][1], 2);
            }
        }

        return $candidates;
    }

    /**
     * Checks the candidate across its column, then across its row again, to center it, then around it.
     */
    private function crossCheck(BinaryImage $image, int $x, int $y, float $moduleSize): ?Point
    {
        $vertical = $this->centerAlong($image, $x, $y, ScanDirection::DOWN, $moduleSize);
        if ($vertical === null) {
            return null;
        }
        [$centerY, $verticalModuleSize] = $vertical;
        $horizontal = $this->centerAlong($image, $x, (int) floor($centerY), ScanDirection::RIGHT, $moduleSize);
        if ($horizontal === null) {
            return null;
        }
        [$centerX, $horizontalModuleSize] = $horizontal;
        $center = new Point($centerX, $centerY);

        return $this->hasRings($image, $center, ($verticalModuleSize + $horizontalModuleSize) / 2) ? $center : null;
    }

    /**
     * @return array{float, float}|null the coordinate along $direction of the center of the dark center run through
     *     ($x, $y), and the module size measured, null if the runs around it are not those of an alignment pattern
     */
    private function centerAlong(
        BinaryImage $image,
        int $x,
        int $y,
        ScanDirection $direction,
        float $moduleSize
    ): ?array {
        if (!$image->isDark($x, $y)) {
            return null;
        }
        $maxRun = (int) ceil(2 * $moduleSize);
        $before = $this->runLengths($image, $x, $y, $direction->opposite(), $maxRun);
        $after = $this->runLengths($image, $x, $y, $direction, $maxRun);
        if ($before === null || $after === null) {
            return null;
        }
        $center = $before[0] + $after[0] - 1;
        if (!$this->hasInnerRatio([$before[1], $center, $after[1]], $moduleSize)) {
            return null;
        }
        $step = $direction->dx() + $direction->dy();

        return [
            $direction->coordinate($x, $y) + 0.5 + $step * ($after[0] - $before[0]) / 2,
            ($before[1] + $center + $after[1]) / 3,
        ];
    }

    /**
     * Random data modules often hold a light, dark, light sequence across both a row and a column, seldom the two
     * rings of an alignment pattern. Whatever the rotation of the symbol, the points at 1.2 modules from the center
     * lie in the light ring, and those at 2.15 modules in the dark ring.
     */
    private function hasRings(BinaryImage $image, Point $center, float $moduleSize): bool
    {
        $misses = 0;
        for ($i = 0; $i < self::RING_POINTS; $i++) {
            $angle = 2 * M_PI * ($i + 0.5) / self::RING_POINTS;
            $direction = new Point(cos($angle), sin($angle));
            $light = $center->plus($direction->times(self::LIGHT_RING * $moduleSize));
            $dark = $center->plus($direction->times(self::DARK_RING * $moduleSize));
            $misses += (int) $image->isDark($light->pixelX(), $light->pixelY());
            $misses += (int) !$image->isDark($dark->pixelX(), $dark->pixelY());
        }

        return $misses <= self::MAX_RING_MISSES;
    }

    /**
     * @return array{int, int}|null lengths of the dark run from ($x, $y) and of the light run after it, null if one
     *     of them is longer than $maxRun or if no dark pixel follows the light run
     */
    private function runLengths(BinaryImage $image, int $x, int $y, ScanDirection $direction, int $maxRun): ?array
    {
        $dx = $direction->dx();
        $dy = $direction->dy();
        $lengths = [0, 0];
        foreach ([true, false] as $index => $dark) {
            while ($image->isDark($x, $y) === $dark) {
                $lengths[$index]++;
                $x += $dx;
                $y += $dy;
                if ($lengths[$index] > $maxRun || $x < 0 || $y < 0 || $x >= $image->width() || $y >= $image->height()) {
                    return null;
                }
            }
        }

        return $lengths;
    }

    /**
     * @param array{int, int, int} $counts lengths of the light, dark and light inner runs
     */
    private function hasInnerRatio(array $counts, float $moduleSize): bool
    {
        $measured = array_sum($counts) / 3;
        if ($measured < $moduleSize / 2 || $measured > 2 * $moduleSize) {
            return false;
        }
        $maxVariance = $measured * self::MAX_VARIANCE;

        return abs($counts[0] - $measured) < $maxVariance
            && abs($counts[1] - $measured) < $maxVariance
            && abs($counts[2] - $measured) < $maxVariance;
    }
}
