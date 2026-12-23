<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Decoder\ImageReader\BinaryImage;
use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;

/**
 * Finds a symbol in a black and white image and reads its modules: finder patterns, size of the symbol, then module
 * grid. If no symbol is found, the image is tried again with its colors swapped (light symbol on a dark background).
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

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self(FinderPatternFinder::create($logger), GridSampler::create(), $logger);
    }

    private function __construct(
        private readonly FinderPatternFinder $finderPatternFinder,
        private readonly GridSampler $gridSampler,
        private readonly ?IOLoggerInterface $logger = null
    ) {
    }

    private function __clone()
    {
    }

    /**
     * @throws DecodingException if no symbol is found
     */
    public function detect(BinaryImage $image): BitMatrix
    {
        foreach ([false, true] as $inverted) {
            $candidate = $inverted ? $image->inverted() : $image;
            $patterns = $this->finderPatternFinder->find($candidate);
            if ($patterns === null) {
                continue;
            }

            [$topLeft, $topRight, $bottomLeft] = $patterns;
            [$size, $fromTimingPatterns] = $this->symbolSize($candidate, $topLeft, $topRight, $bottomLeft);
            if ($inverted && !$fromTimingPatterns) {
                // light on dark symbols are rare: three patterns found in the inverted image without timing patterns
                // between them are not a symbol
                continue;
            }
            $this->logger?->output(
                sprintf(
                    'Finder patterns at (%.1f, %.1f), (%.1f, %.1f), (%.1f, %.1f), symbol of %d modules%s',
                    $topLeft->x(),
                    $topLeft->y(),
                    $topRight->x(),
                    $topRight->y(),
                    $bottomLeft->x(),
                    $bottomLeft->y(),
                    $size,
                    $inverted ? ', light on dark' : ''
                ),
                ['class' => self::class]
            );

            return $this->gridSampler->sample($candidate, $topLeft, $topRight, $bottomLeft, $size);
        }

        throw DecodingException::symbolNotFound();
    }

    /**
     * Counts the modules of the two timing patterns. If neither gives a valid size, the size is estimated from the
     * distance between the finder patterns and their module size, less precise for large symbols.
     *
     * @return array{int, bool} the size, and whether it was read from a timing pattern
     */
    private function symbolSize(
        BinaryImage $image,
        FinderPattern $topLeft,
        FinderPattern $topRight,
        FinderPattern $bottomLeft
    ): array {
        $moduleSize = $this->moduleSize($topLeft, $topRight, $bottomLeft);
        // distance between the finder pattern centers, in modules, plus 3.5 modules on each side
        $centerDistance = ($topLeft->distance($topRight) + $topLeft->distance($bottomLeft)) / 2 / $moduleSize;
        $estimated = self::nearestValidSize((int) round($centerDistance) + 7);

        $timingSizes = [
            $this->timingSize($image, $topLeft, $topRight, $bottomLeft, $moduleSize),
            $this->timingSize($image, $topLeft, $bottomLeft, $topRight, $moduleSize),
        ];
        $sizes = array_values(array_filter($timingSizes, fn(?int $size): bool => $size !== null));
        if ($sizes === []) {
            return [$estimated, false];
        }
        usort($sizes, fn(int $a, int $b): int => abs($a - $estimated) <=> abs($b - $estimated));

        return [$sizes[0], true];
    }

    /**
     * The module size of a finder pattern is measured along the rows and the columns of the image: when the symbol is
     * rotated by an angle θ, these cross it diagonally and measure 1 / cos θ times its module size.
     */
    private function moduleSize(FinderPattern $topLeft, FinderPattern $topRight, FinderPattern $bottomLeft): float
    {
        $measured = ($topLeft->moduleSize() + $topRight->moduleSize() + $bottomLeft->moduleSize()) / 3;
        $angle = atan2($topRight->y() - $topLeft->y(), $topRight->x() - $topLeft->x());
        // angle between the symbol and the nearest axis of the image, from -π/4 to π/4
        $angle -= round($angle / (M_PI / 2)) * (M_PI / 2);

        return $measured * cos($angle);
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
        $otherDistance = $from->distance($other);
        $offsetX = ($other->x() - $from->x()) / $otherDistance * self::TIMING_OFFSET * $moduleSize;
        $offsetY = ($other->y() - $from->y()) / $otherDistance * self::TIMING_OFFSET * $moduleSize;

        $length = $from->distance($to);
        $steps = (int) ceil($length * 2);
        $runs = 0;
        $previous = null;
        for ($step = 0; $step <= $steps; $step++) {
            $t = $step / $steps;
            $x = $from->x() + $t * ($to->x() - $from->x()) + $offsetX;
            $y = $from->y() + $t * ($to->y() - $from->y()) + $offsetY;
            $dark = $image->isDark((int) floor($x), (int) floor($y));
            if ($dark !== $previous) {
                $runs++;
                $previous = $dark;
            }
        }

        $size = $runs + self::MODULES_OUTSIDE_TIMING_RUNS;

        return $size >= self::MIN_SIZE && $size <= self::MAX_SIZE && ($size - self::MIN_SIZE) % 4 === 0 ? $size : null;
    }

    private static function nearestValidSize(int $size): int
    {
        $version = (int) round(($size - self::MIN_SIZE) / 4) + 1;

        return self::MIN_SIZE + 4 * (max(1, min(40, $version)) - 1);
    }
}
