<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Decoder\SymbolDetector\FinderPattern;
use Guillaumetissier\QrCode\Decoder\SymbolDetector\Point;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FinderPatternTest extends TestCase
{
    #[DataProvider('dataIsNear')]
    public function testIsNear(Point $center, float $moduleSize, bool $expected): void
    {
        $pattern = new FinderPattern(new Point(100.0, 50.0), 4.0);

        $this->assertSame($expected, $pattern->isNear($center, $moduleSize));
    }

    /**
     * @return array<string, array{Point, float, bool}>
     */
    public static function dataIsNear(): array
    {
        return [
            'same center' => [new Point(100.0, 50.0), 4.0, true],
            'one module away' => [new Point(104.0, 46.0), 4.0, true],
            'more than one module away horizontally' => [new Point(104.5, 50.0), 4.0, false],
            'more than one module away vertically' => [new Point(100.0, 54.5), 4.0, false],
            'module size twice as large' => [new Point(100.0, 50.0), 8.0, false],
            'module size a bit larger' => [new Point(100.0, 50.0), 5.5, true],
        ];
    }

    public function testCombine(): void
    {
        $pattern = (new FinderPattern(new Point(10.0, 20.0), 2.0))
            ->combine(new Point(12.0, 20.0), 4.0)
            ->combine(new Point(11.0, 23.0), 3.0);

        $this->assertSame(3, $pattern->count());
        $this->assertEqualsWithDelta(11.0, $pattern->center()->x(), 1e-9);
        $this->assertEqualsWithDelta(21.0, $pattern->center()->y(), 1e-9);
        $this->assertEqualsWithDelta(3.0, $pattern->moduleSize(), 1e-9);
    }

    #[DataProvider('dataDistance')]
    public function testDistance(Point $a, Point $b, float $expected): void
    {
        $distance = (new FinderPattern($a, 1.0))->distance(new FinderPattern($b, 1.0));

        $this->assertEqualsWithDelta($expected, $distance, 1e-9);
    }

    /**
     * @return array<string, array{Point, Point, float}>
     */
    public static function dataDistance(): array
    {
        return [
            'same center' => [new Point(5.0, 5.0), new Point(5.0, 5.0), 0.0],
            'horizontal' => [new Point(0.0, 0.0), new Point(70.0, 0.0), 70.0],
            '3-4-5 triangle' => [new Point(1.0, 1.0), new Point(4.0, 5.0), 5.0],
        ];
    }
}
