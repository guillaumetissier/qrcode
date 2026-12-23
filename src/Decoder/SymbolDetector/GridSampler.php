<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Decoder\ImageReader\BinaryImage;

/**
 * Reads the module grid of a symbol from an image. The centers of the finder patterns are the centers of the modules
 * (3, 3), (size - 4, 3) and (3, size - 4): they give the affine transform from module to pixel coordinates, which
 * covers scale, rotation and slight shear, not perspective.
 *
 * @internal
 */
final class GridSampler
{
    /** Module coordinate of the center of a finder pattern, from the nearest edges of the symbol */
    private const FINDER_CENTER = 3.5;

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

    public function sample(
        BinaryImage $image,
        FinderPattern $topLeft,
        FinderPattern $topRight,
        FinderPattern $bottomLeft,
        int $size
    ): BitMatrix {
        $distance = $size - 2 * self::FINDER_CENTER;
        $colX = ($topRight->x() - $topLeft->x()) / $distance;
        $colY = ($topRight->y() - $topLeft->y()) / $distance;
        $rowX = ($bottomLeft->x() - $topLeft->x()) / $distance;
        $rowY = ($bottomLeft->y() - $topLeft->y()) / $distance;

        $matrix = BitMatrix::zeros($size);
        for ($row = 0; $row < $size; $row++) {
            for ($col = 0; $col < $size; $col++) {
                // center of the module, from the center of the top left finder pattern
                $dCol = $col + 0.5 - self::FINDER_CENTER;
                $dRow = $row + 0.5 - self::FINDER_CENTER;
                $x = $topLeft->x() + $dCol * $colX + $dRow * $rowX;
                $y = $topLeft->y() + $dCol * $colY + $dRow * $rowY;
                if ($image->isDark((int) floor($x), (int) floor($y))) {
                    $matrix->setValue(Position::fromTopLeft($col, $row), 1);
                }
            }
        }

        return $matrix;
    }
}
