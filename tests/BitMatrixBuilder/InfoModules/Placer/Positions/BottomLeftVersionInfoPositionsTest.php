<?php

namespace Guillaumetissier\QrCode\Tests\BitMatrixBuilder\InfoModules\Placer\Positions;

use Guillaumetissier\QrCode\BitMatrixBuilder\InfoModules\Placer\Positions\BottomLeftVersionInfoPositions;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Enums\Version;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BottomLeftVersionInfoPositionsTest extends TestCase
{
    /**
     * @param list<Position> $expectedPositions positions of version information bits 17 to 0
     */
    #[DataProvider('dataPositions')]
    public function testPositions(Version $version, array $expectedPositions): void
    {
        $positions = (new BottomLeftVersionInfoPositions())->withVersion($version)->positions();

        $this->assertEquals($expectedPositions, iterator_to_array($positions, false));
    }

    /**
     * ISO/IEC 18004:2015 §7.10: in the bottom-left block, bits 0, 1, 2 are in column 0, rows size-11 to size-9,
     * bits 3, 4, 5 in column 1, ... and bits 15, 16, 17 in column 5. No version information below version 7.
     *
     * @return array<string, array{Version, list<Position>}>
     */
    public static function dataPositions(): array
    {
        $data = ['version 6' => [Version::V06, []]];
        foreach ([Version::V07, Version::V40] as $version) {
            $size = $version->size();
            $positions = [];
            for ($col = 5; $col >= 0; $col--) {
                for ($row = $size - 9; $row >= $size - 11; $row--) {
                    $positions[] = Position::fromTopLeft($col, $row);
                }
            }
            $data["version {$version->value}"] = [$version, $positions];
        }

        return $data;
    }
}
