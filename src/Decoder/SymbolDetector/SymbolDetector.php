<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\SymbolDetector;

use Generator;
use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Decoder\BitMatrixReader\VersionInfoReader\VersionInfoReader;
use Guillaumetissier\QrCode\Decoder\ImageReader\BinaryImage;
use Guillaumetissier\QrCode\Enums\InformationModule;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;
use Guillaumetissier\QrCode\Spec\FunctionPatternPositions\AlignmentPatternCenterPositions;
use Guillaumetissier\QrCode\Spec\InfoModulePositions\InfoModulePositionFactory;

/**
 * Finds a symbol in a black and white image and reads its modules: finder patterns, size of the symbol, alignment
 * pattern, then module grid.
 *
 * A photo can hold several triples of finder-like patterns, and the size of a blurred symbol can be uncertain: the
 * detector yields the possible module grids, most likely first, for the caller to keep the first one it can decode.
 * If no symbol is found, the image is tried again with its colors swapped (light symbol on a dark background).
 *
 * @internal
 */
final class SymbolDetector
{
    private const MIN_SIZE = 21;
    private const MAX_SIZE = 177;
    /** Modules outside the timing pattern on the line between two finder pattern centers (ISO/IEC 18004 §6.3.5) */
    private const MODULES_OUTSIDE_TIMING_RUNS = 12;
    /** From the line between two finder pattern centers (module 3) to the timing pattern (module 6) */
    private const TIMING_OFFSET = 3;
    /** Module coordinate of the center of a finder pattern, from the nearest edges of the symbol */
    private const FINDER_CENTER = 3.5;
    /** Half side of the area searched for an alignment pattern, as a fraction of its distance to the known points */
    private const ALIGNMENT_SEARCH = 0.3;
    /** Smallest half side of the area searched for an alignment pattern, in modules */
    private const MIN_ALIGNMENT_SEARCH = 5;
    /** Largest half side of the area searched for an alignment pattern, in modules */
    private const MAX_ALIGNMENT_SEARCH = 10;
    /** Largest distance, in modules, between an alignment pattern and where the fitted transform puts it */
    private const MAX_RESIDUAL = 1.5;
    /** Alignment patterns missed, beyond those found, after which the others are not searched */
    private const MAX_EXTRA_MISSES = 3;
    /** Size of the symbols of version 6: from version 7, the version information gives the size */
    private const MIN_VERSION_INFO_SIZE = 41;
    /** Number of sizes tried for each triple of finder patterns */
    private const MAX_SIZES = 4;

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self(
            FinderPatternFinder::create($logger),
            AlignmentPatternFinder::create(),
            GridSampler::create(),
            InfoModulePositionFactory::create(),
            VersionInfoReader::create($logger),
            $logger
        );
    }

    private function __construct(
        private readonly FinderPatternFinder $finderPatternFinder,
        private readonly AlignmentPatternFinder $alignmentPatternFinder,
        private readonly GridSampler $gridSampler,
        private readonly InfoModulePositionFactory $infoModulePositionFactory,
        private readonly VersionInfoReader $versionInfoReader,
        private readonly ?IOLoggerInterface $logger = null
    ) {
    }

    private function __clone()
    {
    }

    /**
     * @return BitMatrix the most likely module grid
     * @throws DecodingException if no symbol is found
     */
    public function detect(BinaryImage $image): BitMatrix
    {
        foreach ($this->candidates($image) as $matrix) {
            return $matrix;
        }

        throw DecodingException::symbolNotFound();
    }

    /**
     * @param bool $lightOnDark whether to try the image with its colors swapped, if no symbol is found in it
     * @return Generator<BitMatrix> the possible module grids, most likely first
     */
    public function candidates(BinaryImage $image, bool $lightOnDark = true): Generator
    {
        foreach ($lightOnDark ? [false, true] : [false] as $inverted) {
            $candidate = $inverted ? $image->inverted() : $image;
            foreach ($this->finderPatternFinder->find($candidate) as [$topLeft, $topRight, $bottomLeft]) {
                [$sizes, $fromTimingPatterns] = $this->symbolSizes($candidate, $topLeft, $topRight, $bottomLeft);
                if ($inverted && !$fromTimingPatterns) {
                    // light on dark symbols are rare: three patterns found in the inverted image without timing
                    // patterns between them are not a symbol
                    continue;
                }
                foreach ($sizes as $size) {
                    $this->logger?->output(
                        sprintf(
                            'Finder patterns at %s, %s, %s, symbol of %d modules%s',
                            $topLeft->center(),
                            $topRight->center(),
                            $bottomLeft->center(),
                            $size,
                            $inverted ? ', light on dark' : ''
                        ),
                        ['class' => self::class]
                    );
                    foreach ($this->transforms($candidate, $topLeft, $topRight, $bottomLeft, $size) as $transform) {
                        yield $this->gridSampler->sample($candidate, $transform, $size);
                    }
                }
            }
        }
    }

    /**
     * The size read from the version information comes first, then the sizes read from the timing patterns, then the
     * size estimated from the distance between the finder patterns and their module size, less precise for large
     * symbols or in perspective, then its neighbors.
     *
     * @return array{list<int>, bool} the possible sizes, most likely first, and whether one was read from the version
     *     information or a timing pattern
     */
    private function symbolSizes(
        BinaryImage $image,
        FinderPattern $topLeft,
        FinderPattern $topRight,
        FinderPattern $bottomLeft
    ): array {
        $correction = $this->moduleSizeCorrection($topLeft, $topRight);
        $moduleSize = ($topLeft->moduleSize() + $topRight->moduleSize() + $bottomLeft->moduleSize()) / 3 * $correction;
        // distance between the finder pattern centers, in modules (with the module sizes of both, which differ in
        // perspective), plus 3.5 modules on each side
        $centerDistance = (
            $topLeft->distance($topRight) / ($topLeft->moduleSize() + $topRight->moduleSize()) * 2
            + $topLeft->distance($bottomLeft) / ($topLeft->moduleSize() + $bottomLeft->moduleSize()) * 2
        ) / 2 / $correction;
        $estimated = self::nearestValidSize((int) round($centerDistance) + 7);

        $readSizes = array_filter([
            $this->timingSize($image, $topLeft, $topRight, $bottomLeft, $moduleSize),
            $this->timingSize($image, $topLeft, $bottomLeft, $topRight, $moduleSize),
        ]);
        usort($readSizes, fn(int $a, int $b): int => abs($a - $estimated) <=> abs($b - $estimated));
        // random modules are within 3 errors of a version information more than one time in ten: it is read only
        // where it can be
        if (max([$estimated, ...$readSizes]) >= self::MIN_VERSION_INFO_SIZE) {
            $versionSize = $this->versionSize($image, $topLeft, $topRight, $bottomLeft, $correction);
            if ($versionSize !== null) {
                array_unshift($readSizes, $versionSize);
            }
        }

        $sizes = array_merge($readSizes, [$estimated, $estimated + 4, $estimated - 4]);
        $sizes = array_filter($sizes, fn(int $size): bool => $size >= self::MIN_SIZE && $size <= self::MAX_SIZE);

        return [array_slice(array_values(array_unique($sizes)), 0, self::MAX_SIZES), $readSizes !== []];
    }

    /**
     * From version 7, the version information is in two blocks of 6 x 3 modules (ISO/IEC 18004:2015 §7.10), next to
     * the top right and bottom left finder patterns: they are read with the module size and the orientation of these
     * patterns, without knowing the size of the symbol.
     *
     * @return int|null the size given by the version information, null if neither block can be read
     */
    private function versionSize(
        BinaryImage $image,
        FinderPattern $topLeft,
        FinderPattern $topRight,
        FinderPattern $bottomLeft,
        float $correction
    ): ?int {
        $alongRow = $topRight->center()->minus($topLeft->center());
        $alongRow = $alongRow->times(1 / $alongRow->length());
        $alongColumn = $bottomLeft->center()->minus($topLeft->center());
        $alongColumn = $alongColumn->times(1 / $alongColumn->length());

        // the positions of the blocks, relative to the finder patterns, are the same in all versions
        $reference = Version::V07;
        $far = $reference->size() - self::FINDER_CENTER;
        $blocks = [
            [InformationModule::TOP_RIGHT_VERSION_INFO, $topRight, new Point($far, self::FINDER_CENTER)],
            [InformationModule::BOTTOM_LEFT_VERSION_INFO, $bottomLeft, new Point(self::FINDER_CENTER, $far)],
        ];
        $copies = [];
        foreach ($blocks as [$block, $pattern, $patternModule]) {
            $moduleSize = $pattern->moduleSize() * $correction;
            $positions = $this->infoModulePositionFactory->createInfoModulePositions($block, $reference);
            $bits = '';
            foreach ($positions?->positions() ?? [] as $position) {
                $offset = (new Point($position->col() + 0.5, $position->row() + 0.5))->minus($patternModule);
                $pixel = $pattern->center()
                    ->plus($alongRow->times($offset->x() * $moduleSize))
                    ->plus($alongColumn->times($offset->y() * $moduleSize));
                $bits .= $image->isDark($pixel->pixelX(), $pixel->pixelY()) ? '1' : '0';
            }
            $copies[] = $bits;
        }

        $version = $this->versionInfoReader->closest($copies);
        if ($version !== null) {
            $this->logger?->output("Version information read: version {$version->value}", ['class' => self::class]);
        }

        return $version?->size();
    }

    /**
     * The module size of a finder pattern is measured along the rows and the columns of the image: when the symbol is
     * rotated by an angle θ, these cross it diagonally and measure 1 / cos θ times its module size.
     *
     * @return float cos θ, by which the measured module sizes are multiplied
     */
    private function moduleSizeCorrection(FinderPattern $topLeft, FinderPattern $topRight): float
    {
        $alongRow = $topRight->center()->minus($topLeft->center());
        $angle = atan2($alongRow->y(), $alongRow->x());
        // angle between the symbol and the nearest axis of the image, from -π/4 to π/4
        $angle -= round($angle / (M_PI / 2)) * (M_PI / 2);

        return cos($angle);
    }

    /**
     * Counts the runs along the timing pattern that joins the finder patterns $from and $to: it lies 3 modules from
     * the line between their centers, towards $other.
     *
     * @return int|null the size of the symbol, null if the count does not give a valid size
     */
    private function timingSize(
        BinaryImage $image,
        FinderPattern $from,
        FinderPattern $to,
        FinderPattern $other,
        float $moduleSize
    ): ?int {
        // from the line between the finder pattern centers to the timing pattern
        $towardsOther = $other->center()->minus($from->center());
        $offset = $towardsOther->times(self::TIMING_OFFSET * $moduleSize / $towardsOther->length());
        $start = $from->center()->plus($offset);
        $line = $to->center()->minus($from->center());

        // a sample every half pixel
        $steps = (int) ceil($line->length() * 2);
        $runs = 0;
        $previous = null;
        for ($step = 0; $step <= $steps; $step++) {
            $point = $start->plus($line->times($step / $steps));
            $dark = $image->isDark($point->pixelX(), $point->pixelY());
            if ($dark !== $previous) {
                $runs++;
                $previous = $dark;
            }
        }

        $size = $runs + self::MODULES_OUTSIDE_TIMING_RUNS;

        return $size >= self::MIN_SIZE && $size <= self::MAX_SIZE && ($size - self::MIN_SIZE) % 4 === 0 ? $size : null;
    }

    /**
     * The centers of the finder patterns give three points of the transform from module to pixel coordinates. Without
     * a fourth one, it completes a parallelogram: the transform covers scale, rotation and shear, not perspective.
     *
     * The alignment patterns give the other points, which correct the perspective. In versions 2 to 6, the only one
     * is near the bottom right corner. From version 7, they are found one after the other from the top left corner:
     * each one is searched where the transform fitted on the points already known puts it, and the final transform is
     * fitted on all of them, which averages their measurement errors.
     *
     * @return list<PerspectiveTransform> with the alignment patterns if they are found, then without them
     */
    private function transforms(
        BinaryImage $image,
        FinderPattern $topLeft,
        FinderPattern $topRight,
        FinderPattern $bottomLeft,
        int $size
    ): array {
        $near = self::FINDER_CENTER;
        $far = $size - self::FINDER_CENTER;
        $modules = [new Point($near, $near), new Point($far, $near), new Point($near, $far)];
        $pixels = [$topLeft->center(), $topRight->center(), $bottomLeft->center()];
        $corner = $topRight->center()->plus($bottomLeft->center())->minus($topLeft->center());
        $affine = $this->fit([...$modules, new Point($far, $far)], [...$pixels, $corner]);
        if ($affine === null) {
            return [];
        }
        $alignmentCenters = $size > self::MIN_SIZE ? self::alignmentCenters($size) : [];
        // the alignment patterns lie between the top right and bottom left finder patterns: in perspective, their
        // modules are closer to the mean of theirs than to those of the top left one
        $moduleSize = ($topRight->moduleSize() + $bottomLeft->moduleSize()) / 2
            * $this->moduleSizeCorrection($topLeft, $topRight);

        $transforms = [];
        if (count($alignmentCenters) === 1) {
            // a pattern of the data may be closer to where it is expected than the alignment pattern: each one found
            // gives a transform, and the decoding tells the right one
            foreach ($this->findAlignment($image, $affine, $alignmentCenters[0], $modules, $moduleSize) as $point) {
                $transforms[] = $this->fit([...$modules, $alignmentCenters[0]], [...$pixels, $point]);
            }
        } elseif ($alignmentCenters !== []) {
            $current = $affine;
            $misses = 0;
            foreach ($alignmentCenters as $center) {
                $found = $this->findAlignment($image, $current, $center, $modules, $moduleSize)[0] ?? null;
                if ($found === null) {
                    // the first patterns, near the finder patterns, are the easiest to find: when more are missed than
                    // found, the finder patterns are not those of a symbol, or the patterns found are not alignment
                    // patterns
                    if (++$misses >= self::MAX_EXTRA_MISSES + count($modules) - 3) {
                        break;
                    }
                    continue;
                }
                $modules[] = $center;
                $pixels[] = $found;
                $current = $this->fit($modules, $pixels) ?? $current;
            }
            $transforms[] = count($modules) > 3 ? $this->fitWithoutOutliers($modules, $pixels, $moduleSize) : null;
        }
        $transforms[] = $affine;

        return array_values(array_filter($transforms));
    }

    /**
     * @param non-empty-list<Point> $known module coordinates of the points of the transform that are known
     * @return list<Point> the alignment patterns found near where $transform puts the one centered on $center
     */
    private function findAlignment(
        BinaryImage $image,
        PerspectiveTransform $transform,
        Point $center,
        array $known,
        float $moduleSize
    ): array {
        $expected = $transform->transform($center);
        // the farther from the known points, the farther the pattern can be from where it is expected
        $distance = min(array_map(fn(Point $point): float => $point->distance($center), $known));
        $radius = min(
            self::MAX_ALIGNMENT_SEARCH,
            max(self::MIN_ALIGNMENT_SEARCH, self::ALIGNMENT_SEARCH * $distance)
        ) * $moduleSize;
        $found = $this->alignmentPatternFinder->find($image, $expected, $moduleSize, $radius);
        $this->logger?->output(
            sprintf(
                'Alignment pattern of module %s expected at %s: %s',
                $center,
                $expected,
                $found === [] ? 'not found' : 'found at ' . implode(', ', $found)
            ),
            ['class' => self::class]
        );

        return $found;
    }

    /**
     * A pattern of the data, taken for an alignment pattern, is far from where the transform fitted on the other
     * points puts it: the points farther than MAX_RESIDUAL modules are left out, and the transform fitted again.
     *
     * @param list<Point> $modules
     * @param list<Point> $pixels
     */
    private function fitWithoutOutliers(array $modules, array $pixels, float $moduleSize): ?PerspectiveTransform
    {
        $transform = $this->fit($modules, $pixels);
        if ($transform === null) {
            return null;
        }
        $maxResidual = self::MAX_RESIDUAL * $moduleSize;
        // the finder patterns (the first three points) are always kept
        $kept = array_filter(
            array_keys($modules),
            fn(int $index): bool => $index < 3
                || $transform->transform($modules[$index])->distance($pixels[$index]) <= $maxResidual
        );
        if (count($kept) === count($modules)) {
            return $transform;
        }
        $this->logger?->output(
            (count($modules) - count($kept)) . ' alignment patterns left out',
            ['class' => self::class]
        );
        $modules = array_values(array_intersect_key($modules, array_flip($kept)));
        $pixels = array_values(array_intersect_key($pixels, array_flip($kept)));

        return count($modules) > 3 ? $this->fit($modules, $pixels) : null;
    }

    /**
     * @return list<Point> the module coordinates of the centers of the alignment patterns, from the top left corner of
     *     the symbol to its bottom right corner
     */
    private static function alignmentCenters(int $size): array
    {
        $version = Version::from(intdiv($size - self::MIN_SIZE, 4) + 1);
        $centers = [];
        foreach ((new AlignmentPatternCenterPositions())->setVersion($version)->positions() as $position) {
            $centers[] = new Point($position->col() + 0.5, $position->row() + 0.5);
        }
        usort(
            $centers,
            fn(Point $a, Point $b): int => [$a->x() + $a->y(), $a->x()] <=> [$b->x() + $b->y(), $b->x()]
        );

        return $centers;
    }

    /**
     * @param list<Point> $modules
     * @param list<Point> $pixels
     */
    private function fit(array $modules, array $pixels): ?PerspectiveTransform
    {
        try {
            return PerspectiveTransform::fit($modules, $pixels);
        } catch (DecodingException) {
            return null;
        }
    }

    private static function nearestValidSize(int $size): int
    {
        $version = (int) round(($size - self::MIN_SIZE) / 4) + 1;

        return self::MIN_SIZE + 4 * (max(1, min(40, $version)) - 1);
    }
}
