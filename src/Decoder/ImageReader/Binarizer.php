<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\ImageReader;

use Guillaumetissier\QrCode\Logger\IOLoggerInterface;

/**
 * Converts a grayscale image to black and white, with either:
 * - a global threshold, chosen by Otsu's method: the threshold that best separates the luminance histogram into two
 *   classes. Fit for clean images, evenly lit;
 * - local thresholds: the mean luminance around each block of pixels. Fit for photos, with shadows, uneven lighting
 *   or a background as light as the symbol.
 *
 * @internal
 */
final class Binarizer
{
    private const LEVELS = 256;
    private const EPSILON = 1e-9;
    /** Side of the blocks of pixels that share a local threshold */
    private const BLOCK_SIZE = 8;
    /** The threshold of a block is the mean of the blocks up to this distance from it, in blocks */
    private const NEIGHBORHOOD = 2;
    /** Below this range of luminances, a block holds no edge: it is uniform, light or dark */
    private const MIN_CONTRAST = 24;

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

    public function binarize(LuminanceImage $image): BinaryImage
    {
        $bytes = $image->bytes();
        $threshold = $this->otsuThreshold($bytes);
        $this->logger?->output("Threshold = $threshold", ['class' => self::class]);

        // each luminance byte becomes '1' (dark) or '0' (light)
        $pixels = strtr($bytes, self::levels(), self::classes($threshold));

        return new BinaryImage($image->width(), $image->height(), $pixels);
    }

    /**
     * The image is cut into blocks of 8 x 8 pixels. The threshold of a block is the mean luminance of the 5 x 5 blocks
     * around it: a dark module is darker than the paper around it, however lit the paper is.
     */
    public function binarizeLocally(LuminanceImage $image): BinaryImage
    {
        $width = $image->width();
        $height = $image->height();
        $bytes = $image->bytes();
        if ($width === 0 || $height === 0) {
            return new BinaryImage($width, $height, '');
        }
        $means = $this->blockMeans($bytes, $width, $height);
        $numBlockRows = count($means);
        $numBlockCols = count($means[0] ?? []);

        // threshold of each block: the mean of the block means around it
        $thresholds = [];
        for ($blockRow = 0; $blockRow < $numBlockRows; $blockRow++) {
            $top = max(0, $blockRow - self::NEIGHBORHOOD);
            $bottom = min($numBlockRows - 1, $blockRow + self::NEIGHBORHOOD);
            for ($blockCol = 0; $blockCol < $numBlockCols; $blockCol++) {
                $left = max(0, $blockCol - self::NEIGHBORHOOD);
                $right = min($numBlockCols - 1, $blockCol + self::NEIGHBORHOOD);
                $sum = 0;
                for ($row = $top; $row <= $bottom; $row++) {
                    for ($col = $left; $col <= $right; $col++) {
                        $sum += $means[$row][$col];
                    }
                }
                $thresholds[$blockRow][$blockCol] = intdiv($sum, ($bottom - $top + 1) * ($right - $left + 1));
            }
        }

        $levels = self::levels();
        $classes = [];
        $pixels = '';
        for ($y = 0; $y < $height; $y++) {
            $blockThresholds = $thresholds[intdiv($y, self::BLOCK_SIZE)];
            foreach ($blockThresholds as $blockCol => $threshold) {
                $classes[$threshold] ??= self::classes($threshold);
                $x = $blockCol * self::BLOCK_SIZE;
                // the last block of a row is narrower when the width is not a multiple of the block size
                $block = substr($bytes, $y * $width + $x, min(self::BLOCK_SIZE, $width - $x));
                $pixels .= strtr($block, $levels, $classes[$threshold]);
            }
        }
        $this->logger?->output("Local thresholds on $numBlockCols x $numBlockRows blocks", ['class' => self::class]);

        return new BinaryImage($width, $height, $pixels);
    }

    /**
     * A block with little contrast is uniform: its mean is not a threshold between dark and light. It is taken as
     * light (its threshold below its luminances) unless it is darker than the blocks above and to its left, which
     * means that it lies in a dark area.
     *
     * @return list<list<int>> the mean luminance of each block, by block row and block column
     */
    private function blockMeans(string $bytes, int $width, int $height): array
    {
        $numBlockCols = intdiv($width + self::BLOCK_SIZE - 1, self::BLOCK_SIZE);
        $numBlockRows = intdiv($height + self::BLOCK_SIZE - 1, self::BLOCK_SIZE);
        /** @var list<list<int>> $means */
        $means = [];
        for ($blockRow = 0; $blockRow < $numBlockRows; $blockRow++) {
            $sums = array_fill(0, $numBlockCols, 0);
            $mins = array_fill(0, $numBlockCols, self::LEVELS);
            $maxs = array_fill(0, $numBlockCols, -1);
            $firstRow = $blockRow * self::BLOCK_SIZE;
            $lastRow = min($height, $firstRow + self::BLOCK_SIZE);
            for ($y = $firstRow; $y < $lastRow; $y++) {
                /** @var list<int> $row */
                $row = array_values((array) unpack('C*', substr($bytes, $y * $width, $width)));
                foreach (array_chunk($row, self::BLOCK_SIZE) as $blockCol => $values) {
                    $sums[$blockCol] += array_sum($values);
                    $mins[$blockCol] = min($mins[$blockCol], ...$values);
                    $maxs[$blockCol] = max($maxs[$blockCol], ...$values);
                }
            }

            $blockHeight = $lastRow - $firstRow;
            /** @var list<int> $rowMeans */
            $rowMeans = [];
            for ($blockCol = 0; $blockCol < $numBlockCols; $blockCol++) {
                $blockWidth = min(self::BLOCK_SIZE, $width - $blockCol * self::BLOCK_SIZE);
                if ($maxs[$blockCol] - $mins[$blockCol] > self::MIN_CONTRAST) {
                    $rowMeans[] = intdiv($sums[$blockCol], $blockWidth * $blockHeight);
                    continue;
                }
                $mean = intdiv($mins[$blockCol], 2);
                if ($blockRow > 0 && $blockCol > 0) {
                    $neighbors = intdiv(
                        $means[$blockRow - 1][$blockCol] + 2 * $rowMeans[$blockCol - 1]
                        + $means[$blockRow - 1][$blockCol - 1],
                        4
                    );
                    if ($mins[$blockCol] < $neighbors) {
                        $mean = $neighbors;
                    }
                }
                $rowMeans[] = $mean;
            }
            $means[] = $rowMeans;
        }

        return $means;
    }

    /**
     * @return string the 256 luminance levels, as bytes
     */
    private static function levels(): string
    {
        return implode('', array_map('chr', range(0, self::LEVELS - 1)));
    }

    /**
     * @return string the class of each luminance level, '1' (dark) up to $threshold, '0' (light) above it
     */
    private static function classes(int $threshold): string
    {
        return str_repeat('1', $threshold + 1) . str_repeat('0', self::LEVELS - 1 - $threshold);
    }

    /**
     * @param string $luminances one byte per pixel
     * @return int the highest luminance of the dark class
     */
    public function otsuThreshold(string $luminances): int
    {
        /** @var array<int, int> $histogram */
        $histogram = count_chars($luminances, 0);
        $total = strlen($luminances);
        $sum = 0;
        foreach ($histogram as $level => $count) {
            $sum += $level * $count;
        }

        $firstBest = 0;
        $lastBest = 0;
        $maxVariance = -1.0;
        $darkCount = 0;
        $darkSum = 0;
        for ($level = 0; $level < self::LEVELS - 1; $level++) {
            $darkCount += $histogram[$level];
            $darkSum += $level * $histogram[$level];
            $lightCount = $total - $darkCount;
            if ($darkCount === 0 || $lightCount === 0) {
                continue;
            }
            $meanDifference = $darkSum / $darkCount - ($sum - $darkSum) / $lightCount;
            $variance = $darkCount * $lightCount * $meanDifference * $meanDifference;
            if ($variance > $maxVariance * (1 + self::EPSILON)) {
                $maxVariance = $variance;
                $firstBest = $level;
                $lastBest = $level;
            } elseif ($variance >= $maxVariance * (1 - self::EPSILON)) {
                $lastBest = $level;
            }
        }

        // an empty range of luminances between the two classes gives the same variance for each of its levels:
        // the threshold is put in its middle
        return intdiv($firstBest + $lastBest, 2);
    }
}
