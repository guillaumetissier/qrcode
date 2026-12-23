<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\ImageReader;

/**
 * Grayscale image: the luminance of each pixel, from 0 (black) to 255 (white).
 *
 * @internal
 */
final class LuminanceImage
{
    /**
     * @param string $bytes one byte per pixel (its luminance), row by row, from the top left pixel: 1 byte instead of
     *     the 16 or more of a PHP integer, so that large images fit in memory
     */
    public function __construct(
        private readonly int $width,
        private readonly int $height,
        private readonly string $bytes
    ) {
    }

    public function width(): int
    {
        return $this->width;
    }

    public function height(): int
    {
        return $this->height;
    }

    public function luminance(int $x, int $y): int
    {
        return ord($this->bytes[$y * $this->width + $x]);
    }

    public function bytes(): string
    {
        return $this->bytes;
    }

    /**
     * @return list<int>
     */
    public function luminances(): array
    {
        /** @var array<int, int> $luminances */
        $luminances = unpack('C*', $this->bytes) ?: [];

        return array_values($luminances);
    }
}
