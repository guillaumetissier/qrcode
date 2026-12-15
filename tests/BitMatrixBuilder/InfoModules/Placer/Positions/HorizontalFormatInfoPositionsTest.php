<?php

namespace Guillaumetissier\QrCode\Tests\BitMatrixBuilder\InfoModules\Placer\Positions;

use Guillaumetissier\QrCode\BitMatrixBuilder\InfoModules\Placer\Positions\HorizontalFormatInfoPositions;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Enums\Version;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HorizontalFormatInfoPositionsTest extends TestCase
{
    /**
     * @param list<Position> $expectedPositions positions of format information bits 14 to 0
     */
    #[DataProvider('dataPositions')]
    public function testPositions(Version $version, array $expectedPositions): void
    {
        $positions = (new HorizontalFormatInfoPositions())->withVersion($version)->positions();

        $this->assertEquals($expectedPositions, iterator_to_array($positions, false));
    }

    /**
     * ISO/IEC 18004:2015 §7.9.1, row 8: bit i (i = 0 to 7) is in column size-1-i,
     * bit 8 in column 7 and bit i (i = 9 to 14) in column 14-i.
     *
     * @return array<string, array{Version, list<Position>}>
     */
    public static function dataPositions(): array
    {
        $data = [];
        foreach ([Version::V01, Version::V07, Version::V40] as $version) {
            $size = $version->size();
            $positions = [];
            for ($bit = 14; $bit >= 0; $bit--) {
                $col = match (true) {
                    $bit <= 7 => $size - 1 - $bit,
                    $bit === 8 => 7,
                    default => 14 - $bit,
                };
                $positions[] = Position::fromTopLeft($col, 8);
            }
            $data["version {$version->value}"] = [$version, $positions];
        }

        return $data;
    }
}
