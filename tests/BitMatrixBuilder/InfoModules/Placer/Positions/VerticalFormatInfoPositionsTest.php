<?php

namespace Guillaumetissier\QrCode\Tests\BitMatrixBuilder\InfoModules\Placer\Positions;

use Guillaumetissier\QrCode\BitMatrixBuilder\InfoModules\Placer\Positions\VerticalFormatInfoPositions;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Enums\Version;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VerticalFormatInfoPositionsTest extends TestCase
{
    /**
     * @param list<Position> $expectedPositions positions of format information bits 14 to 0
     */
    #[DataProvider('dataPositions')]
    public function testPositions(Version $version, array $expectedPositions): void
    {
        $positions = (new VerticalFormatInfoPositions())->withVersion($version)->positions();

        $this->assertEquals($expectedPositions, iterator_to_array($positions, false));
    }

    /**
     * ISO/IEC 18004:2015 §7.9.1, column 8: bit i (i = 0 to 5) is in row i, bit 6 in row 7, bit 7 in row 8
     * and bit i (i = 8 to 14) in row size-15+i.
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
                $row = match (true) {
                    $bit <= 5 => $bit,
                    $bit === 6 => 7,
                    $bit === 7 => 8,
                    default => $size - 15 + $bit,
                };
                $positions[] = Position::fromTopLeft(8, $row);
            }
            $data["version {$version->value}"] = [$version, $positions];
        }

        return $data;
    }
}
