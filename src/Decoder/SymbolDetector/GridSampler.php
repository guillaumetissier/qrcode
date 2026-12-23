<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Decoder\ImageReader\BinaryImage;

/**
 * Reads the module grid of a symbol from an image: each module is read at its center, mapped from module to pixel
 * coordinates by a perspective transform.
 *
 * @internal
 */
final class GridSampler
{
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
     * @param PerspectiveTransform $moduleToPixel maps module coordinates, (0, 0) at the top left corner of the symbol
     *     and (size, size) at its bottom right corner, to pixel coordinates
     */
    public function sample(BinaryImage $image, PerspectiveTransform $moduleToPixel, int $size): BitMatrix
    {
        $matrix = BitMatrix::zeros($size);
        for ($row = 0; $row < $size; $row++) {
            for ($col = 0; $col < $size; $col++) {
                $center = $moduleToPixel->transform(new Point($col + 0.5, $row + 0.5));
                if ($image->isDark($center->pixelX(), $center->pixelY())) {
                    $matrix->setValue(Position::fromTopLeft($col, $row), 1);
                }
            }
        }

        return $matrix;
    }
}
