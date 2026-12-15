<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\BitMatrixBuilder\InfoModules\Placer\Positions;

use Generator;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Exception\MissingInfoException;

class HorizontalFormatInfoPositions extends AbstractInfoModulePositions
{
    /**
     * Format information modules of row 8, in the order of the 15-bit format information string,
     * most significant bit (bit 14) first (ISO/IEC 18004:2015 §7.9.1):
     * - bits 14 to 9 in columns 0 to 5 and bit 8 in column 7, below the top-left finder pattern;
     * - bits 7 to 0 in columns size-8 to size-1, below the top-right finder pattern.
     *
     * @return Generator<Position>
     *
     * @throws MissingInfoException
     */
    public function positions(): Generator
    {
        $row = 8;
        $size = $this->version()->size();

        for ($col = 0; $col <= 5; $col++) {
            yield Position::fromTopLeft($col, $row);
        }

        yield Position::fromTopLeft(7, $row);

        for ($col = $size - 8; $col <= $size - 1; $col++) {
            yield Position::fromTopLeft($col, $row);
        }
    }
}
