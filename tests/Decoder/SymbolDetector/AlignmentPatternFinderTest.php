<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Decoder\ImageReader\BinaryImage;
use Guillaumetissier\QrCode\Decoder\SymbolDetector\AlignmentPatternFinder;
use Guillaumetissier\QrCode\Decoder\SymbolDetector\Point;
use Guillaumetissier\QrCode\Tests\Support\QrImageFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AlignmentPatternFinderTest extends TestCase
{
    private const MARGIN = 4;

    #[DataProvider('dataFind')]
    public function testFind(string $text, int $scale, float $offsetX, float $offsetY): void
    {
        $matrix = QrImageFactory::matrix($text);
        $this->assertGreaterThan(21, $matrix->size());
        $image = QrImageFactory::binarize(QrImageFactory::render($matrix, $scale, self::MARGIN));
        // the bottom right alignment pattern is centred on the module 7 modules from the right and bottom edges
        $center = (self::MARGIN + $matrix->size() - 6.5) * $scale;
        $expected = new Point($center + $offsetX * $scale, $center + $offsetY * $scale);

        $found = AlignmentPatternFinder::create()->find($image, $expected, $scale, 8.0 * $scale);

        $this->assertNotEmpty($found);
        $this->assertLessThanOrEqual(3, count($found));
        $distances = array_map(fn(Point $point): float => $point->distance(new Point($center, $center)), $found);
        $this->assertLessThanOrEqual(1.0, min($distances));
        $toExpected = array_map(fn(Point $point): float => $point->distance($expected), $found);
        $sorted = $toExpected;
        sort($sorted);
        $this->assertSame($sorted, $toExpected, 'closest to the expected center first');
    }

    /**
     * @return array<string, array{string, int, float, float}>
     */
    public static function dataFind(): array
    {
        $version2 = 'HELLO WORLD 1234567890 ABCDEF';

        return [
            'version 2, where expected' => [$version2, 4, 0.0, 0.0],
            'version 2, expected a few modules off' => [$version2, 4, 3.0, -2.0],
            'version 2, big modules' => [$version2, 8, -3.0, 3.0],
            'version 7' => [str_repeat('decoder ', 14), 3, 2.0, 2.0],
        ];
    }

    #[DataProvider('dataFindNothing')]
    public function testFindNothing(BinaryImage $image, Point $expected, float $radius): void
    {
        $this->assertSame([], AlignmentPatternFinder::create()->find($image, $expected, 4.0, $radius));
    }

    /**
     * @return array<string, array{BinaryImage, Point, float}>
     */
    public static function dataFindNothing(): array
    {
        $symbol = QrImageFactory::binarize(QrImageFactory::render(QrImageFactory::matrix('HELLO'), 4, self::MARGIN));
        // center of the top left finder pattern
        $finder = new Point(30.0, 30.0);

        return [
            'blank image' => [new BinaryImage(100, 100, str_repeat('0', 10000)), new Point(50.0, 50.0), 30.0],
            'dark image' => [new BinaryImage(100, 100, str_repeat('1', 10000)), new Point(50.0, 50.0), 30.0],
            'zero-size image' => [new BinaryImage(0, 0, ''), new Point(10.0, 10.0), 20.0],
            'finder pattern' => [$symbol, $finder, 8.0],
            'area outside the image' => [$symbol, new Point(1000.0, 1000.0), 20.0],
        ];
    }
}
