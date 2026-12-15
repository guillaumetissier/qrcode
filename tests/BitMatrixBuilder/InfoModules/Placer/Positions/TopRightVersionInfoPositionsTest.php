<?php

namespace Guillaumetissier\QrCode\Tests\BitMatrixBuilder\InfoModules\Placer\Positions;

use Guillaumetissier\QrCode\BitMatrixBuilder\InfoModules\Placer\Positions\TopRightVersionInfoPositions;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Enums\Version;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TopRightVersionInfoPositionsTest extends TestCase
{
    /**
     * @param list<Position> $expectedPositions positions of version information bits 17 to 0
     */
    #[DataProvider('dataPositions')]
    public function testPositions(Version $version, array $expectedPositions): void
    {
        $positions = (new TopRightVersionInfoPositions())->withVersion($version)->positions();

        $this->assertEquals($expectedPositions, iterator_to_array($positions, false));
    }

    /**
     * ISO/IEC 18004:2015 §7.10: in the top-right block, bits 0, 1, 2 are in row 0, columns size-11 to size-9,
     * bits 3, 4, 5 in row 1, ... and bits 15, 16, 17 in row 5.
     *
     * @return array<string, array{Version, list<Position>}>
     */
    public static function dataPositions(): array
    {
        $data = [];
        foreach ([Version::V07, Version::V40] as $version) {
            $size = $version->size();
            $positions = [];
            for ($row = 5; $row >= 0; $row--) {
                for ($col = $size - 9; $col >= $size - 11; $col--) {
                    $positions[] = Position::fromTopLeft($col, $row);
                }
            }
            $data["version {$version->value}"] = [$version, $positions];
        }

        return $data;
    }
}
