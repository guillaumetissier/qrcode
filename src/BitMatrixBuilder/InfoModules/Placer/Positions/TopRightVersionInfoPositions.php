<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\BitMatrixBuilder\InfoModules\Placer\Positions;

use Generator;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Exception\MissingInfoException;

final class TopRightVersionInfoPositions extends AbstractInfoModulePositions
{
    /**
     * Version information block left of the top-right finder pattern (6 rows x 3 columns), in the order of
     * the 18-bit version information string, most significant bit (bit 17) first
     * (ISO/IEC 18004:2015 §7.10): bit i is in row i / 3 and column size-11 + i % 3,
     * so bit 17 is in the bottom-right corner of the block and bit 0 in its top-left corner.
     *
     * @return Generator<Position>
     *
     * @throws MissingInfoException
     */
    public function positions(): Generator
    {
        $colOffset = $this->version()->size() - 11;
        for ($bit = 17; $bit >= 0; $bit--) {
            yield Position::fromTopLeft($colOffset + $bit % 3, intdiv($bit, 3));
        }
    }
}
