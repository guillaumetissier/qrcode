<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\ImageReader;

/**
 * Black and white image: each pixel is dark or light.
 *
 * @internal
 */
final class BinaryImage
{
    private const DARK = '1';
    private const LIGHT = '0';

    /**
     * @param string $pixels one character per pixel ('1' dark, '0' light), row by row, from the top left pixel
     */
    public function __construct(
        private readonly int $width,
        private readonly int $height,
        private readonly string $pixels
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

    /**
     * Pixels outside the image are light, like a quiet zone.
     */
    public function isDark(int $x, int $y): bool
    {
        if ($x < 0 || $y < 0 || $x >= $this->width || $y >= $this->height) {
            return false;
        }

        return $this->pixels[$y * $this->width + $x] === self::DARK;
    }

    /**
     * @return self the same image, with dark and light pixels swapped (light symbol on a dark background)
     */
    public function inverted(): self
    {
        $swapped = strtr($this->pixels, self::DARK . self::LIGHT, self::LIGHT . self::DARK);

        return new self($this->width, $this->height, $swapped);
    }
}
