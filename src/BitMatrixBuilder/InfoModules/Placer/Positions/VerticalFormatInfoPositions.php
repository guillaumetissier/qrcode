<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\BitMatrixBuilder\InfoModules\Placer\Positions;

use Generator;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Exception\MissingInfoException;

final class VerticalFormatInfoPositions extends AbstractInfoModulePositions
{
    /**
     * Format information modules of column 8, in the order of the 15-bit format information string,
     * most significant bit (bit 14) first (ISO/IEC 18004:2015 §7.9.1), from bottom to top:
     * - bits 14 to 8 in rows size-1 to size-7, right of the bottom-left finder pattern;
     * - bits 7 to 0 in rows 8, 7 and 5 to 0, right of the top-left finder pattern.
     *
     * @return Generator<Position>
     *
     * @throws MissingInfoException
     */
    public function positions(): Generator
    {
        $col = 8;
        $size = $this->version()->size();

        for ($row = $size - 1; $row >= $size - 7; $row--) {
            yield Position::fromTopLeft($col, $row);
        }

        for ($row = 8; $row >= 0; $row--) {
            if ($row === 6) {
                continue;
            }
            yield Position::fromTopLeft($col, $row);
        }
    }
}
