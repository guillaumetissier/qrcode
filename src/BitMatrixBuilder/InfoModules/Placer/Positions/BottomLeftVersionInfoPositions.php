<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\BitMatrixBuilder\InfoModules\Placer\Positions;

use Generator;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\MissingInfoException;

class BottomLeftVersionInfoPositions extends AbstractInfoModulePositions
{
    /**
     * Version information block above the bottom-left finder pattern (3 rows x 6 columns), in the order of
     * the 18-bit version information string, most significant bit (bit 17) first
     * (ISO/IEC 18004:2015 §7.10): bit i is in row size-11 + i % 3 and column i / 3,
     * i.e. the transpose of the top-right block.
     *
     * @return Generator<Position>
     *
     * @throws MissingInfoException
     */
    public function positions(): Generator
    {
        $version = $this->version();
        if ($version->value < Version::V07->value) {
            return;
        }

        $rowOffset = $version->size() - 11;
        for ($bit = 17; $bit >= 0; $bit--) {
            yield Position::fromTopLeft(intdiv($bit, 3), $rowOffset + $bit % 3);
        }
    }
}
