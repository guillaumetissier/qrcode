<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Decoder\SymbolDetector\ScanDirection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ScanDirectionTest extends TestCase
{
    #[DataProvider('dataStep')]
    public function testStep(ScanDirection $direction, int $expectedDx, int $expectedDy): void
    {
        $this->assertSame($expectedDx, $direction->dx());
        $this->assertSame($expectedDy, $direction->dy());
    }

    /**
     * @return array<string, array{ScanDirection, int, int}>
     */
    public static function dataStep(): array
    {
        return [
            'along a row' => [ScanDirection::ALONG_ROW, 1, 0],
            'along a column' => [ScanDirection::ALONG_COLUMN, 0, 1],
        ];
    }

    #[DataProvider('dataCoordinate')]
    public function testCoordinate(ScanDirection $direction, int $x, int $y, int $expected): void
    {
        $this->assertSame($expected, $direction->coordinate($x, $y));
    }

    /**
     * @return array<string, array{ScanDirection, int, int, int}>
     */
    public static function dataCoordinate(): array
    {
        return [
            'along a row: the abscissa' => [ScanDirection::ALONG_ROW, 12, 34, 12],
            'along a column: the ordinate' => [ScanDirection::ALONG_COLUMN, 12, 34, 34],
        ];
    }
}
