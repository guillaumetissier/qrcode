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
            'right' => [ScanDirection::RIGHT, 1, 0],
            'left' => [ScanDirection::LEFT, -1, 0],
            'down: the y axis of an image points down' => [ScanDirection::DOWN, 0, 1],
            'up' => [ScanDirection::UP, 0, -1],
        ];
    }

    #[DataProvider('dataOpposite')]
    public function testOpposite(ScanDirection $direction, ScanDirection $expected): void
    {
        $this->assertSame($expected, $direction->opposite());
        $this->assertSame($direction, $direction->opposite()->opposite());
        $this->assertSame(-$direction->dx(), $direction->opposite()->dx());
        $this->assertSame(-$direction->dy(), $direction->opposite()->dy());
    }

    /**
     * @return array<string, array{ScanDirection, ScanDirection}>
     */
    public static function dataOpposite(): array
    {
        return [
            'right' => [ScanDirection::RIGHT, ScanDirection::LEFT],
            'left' => [ScanDirection::LEFT, ScanDirection::RIGHT],
            'down' => [ScanDirection::DOWN, ScanDirection::UP],
            'up' => [ScanDirection::UP, ScanDirection::DOWN],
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
            'right: the abscissa' => [ScanDirection::RIGHT, 12, 34, 12],
            'left: the abscissa' => [ScanDirection::LEFT, 12, 34, 12],
            'down: the ordinate' => [ScanDirection::DOWN, 12, 34, 34],
            'up: the ordinate' => [ScanDirection::UP, 12, 34, 34],
        ];
    }
}
