<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\ImageReader;

use Guillaumetissier\QrCode\Logger\IOLoggerInterface;

/**
 * Converts a grayscale image to black and white with a global threshold, chosen by Otsu's method: the threshold
 * that best separates the luminance histogram into two classes. Fit for clean images, evenly lit.
 *
 * @internal
 */
final class Binarizer
{
    private const LEVELS = 256;
    private const EPSILON = 1e-9;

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
        $levels = implode('', array_map('chr', range(0, self::LEVELS - 1)));
        $classes = str_repeat('1', $threshold + 1) . str_repeat('0', self::LEVELS - 1 - $threshold);
        $pixels = strtr($bytes, $levels, $classes);

        return new BinaryImage($image->width(), $image->height(), $pixels);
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
