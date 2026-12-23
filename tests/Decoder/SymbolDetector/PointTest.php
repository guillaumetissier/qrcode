<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Decoder\SymbolDetector\Point;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PointTest extends TestCase
{
    #[DataProvider('dataPixel')]
    public function testPixel(Point $point, int $expectedX, int $expectedY): void
    {
        $this->assertSame($expectedX, $point->pixelX());
        $this->assertSame($expectedY, $point->pixelY());
    }

    /**
     * @return array<string, array{Point, int, int}>
     */
    public static function dataPixel(): array
    {
        return [
            'corner of a pixel' => [new Point(3.0, 4.0), 3, 4],
            'inside a pixel' => [new Point(3.99, 4.5), 3, 4],
            'negative coordinates' => [new Point(-0.5, -1.2), -1, -2],
        ];
    }

    #[DataProvider('dataArithmetic')]
    public function testArithmetic(Point $result, float $expectedX, float $expectedY): void
    {
        $this->assertEqualsWithDelta($expectedX, $result->x(), 1e-9);
        $this->assertEqualsWithDelta($expectedY, $result->y(), 1e-9);
    }

    /**
     * @return array<string, array{Point, float, float}>
     */
    public static function dataArithmetic(): array
    {
        $a = new Point(1.5, 2.0);
        $b = new Point(4.0, -1.0);

        return [
            'plus' => [$a->plus($b), 5.5, 1.0],
            'minus' => [$b->minus($a), 2.5, -3.0],
            'times' => [$a->times(2.0), 3.0, 4.0],
            'times zero' => [$a->times(0.0), 0.0, 0.0],
        ];
    }

    #[DataProvider('dataDistance')]
    public function testDistance(Point $a, Point $b, float $expected): void
    {
        $this->assertEqualsWithDelta($expected, $a->distance($b), 1e-9);
        $this->assertEqualsWithDelta($expected, $b->minus($a)->length(), 1e-9);
    }

    /**
     * @return array<string, array{Point, Point, float}>
     */
    public static function dataDistance(): array
    {
        return [
            'same point' => [new Point(2.0, 2.0), new Point(2.0, 2.0), 0.0],
            '3-4-5 triangle' => [new Point(0.0, 0.0), new Point(3.0, 4.0), 5.0],
            'diagonal' => [new Point(1.0, 1.0), new Point(2.0, 2.0), M_SQRT2],
        ];
    }

    #[DataProvider('dataCrossProduct')]
    public function testCrossProduct(Point $a, Point $b, float $expected): void
    {
        $this->assertEqualsWithDelta($expected, $a->crossProduct($b), 1e-9);
    }

    /**
     * @return array<string, array{Point, Point, float}>
     */
    public static function dataCrossProduct(): array
    {
        return [
            // the y axis of an image points down: from right to down is clockwise
            'right then down: clockwise' => [new Point(1.0, 0.0), new Point(0.0, 1.0), 1.0],
            'down then right: counterclockwise' => [new Point(0.0, 1.0), new Point(1.0, 0.0), -1.0],
            'parallel' => [new Point(2.0, 1.0), new Point(4.0, 2.0), 0.0],
        ];
    }

    public function testToString(): void
    {
        $this->assertSame('(12.3, -4.0)', (string) new Point(12.34, -4.0));
    }
}
