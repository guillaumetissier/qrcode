<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Decoder\ImageReader\BinaryImage;
use Guillaumetissier\QrCode\Decoder\SymbolDetector\FinderPattern;
use Guillaumetissier\QrCode\Decoder\SymbolDetector\FinderPatternFinder;
use Guillaumetissier\QrCode\Tests\Support\QrImageFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FinderPatternFinderTest extends TestCase
{
    #[DataProvider('dataFind')]
    public function testFind(int $rotation, int $scale, int $margin): void
    {
        $matrix = QrImageFactory::matrix('https://github.com/guillaumetissier/qrcode');
        $size = $matrix->size();
        $image = QrImageFactory::render($matrix, $scale, $margin);
        $side = ($size + 2 * $margin) * $scale;
        if ($rotation !== 0) {
            $rotated = imagerotate($image, $rotation, 0xFFFFFF);
            $this->assertNotFalse($rotated);
            $image = $rotated;
        }

        $patterns = FinderPatternFinder::create()->find(QrImageFactory::binarize($image));

        $this->assertNotEmpty($patterns);
        $near = ($margin + 3.5) * $scale;
        $far = ($margin + $size - 3.5) * $scale;
        $expected = array_map(
            fn(array $point): array => match ($rotation) {
                90 => [$point[1], $side - $point[0]],
                180 => [$side - $point[0], $side - $point[1]],
                270 => [$side - $point[1], $point[0]],
                default => $point,
            },
            [[$near, $near], [$far, $near], [$near, $far]]
        );
        foreach ($patterns[0] as $index => $pattern) {
            $center = $pattern->center();
            $this->assertEqualsWithDelta($expected[$index][0], $center->x(), $scale, "x of pattern $index");
            $this->assertEqualsWithDelta($expected[$index][1], $center->y(), $scale, "y of pattern $index");
            $this->assertEqualsWithDelta($scale, $pattern->moduleSize(), $scale / 2.0, "module size $index");
        }
    }

    /**
     * @return array<string, array{int, int, int}>
     */
    public static function dataFind(): array
    {
        return [
            'not rotated' => [0, 4, 4],
            'rotated by 90 degrees' => [90, 4, 4],
            'rotated by 180 degrees' => [180, 4, 4],
            'rotated by 270 degrees' => [270, 4, 4],
            'small modules' => [0, 2, 4],
            'big modules' => [0, 8, 4],
            'no margin' => [0, 4, 0],
            'no margin, rotated by 90 degrees' => [90, 3, 0],
        ];
    }

    #[DataProvider('dataFindNothing')]
    public function testFindNothing(BinaryImage $image): void
    {
        $this->assertSame([], FinderPatternFinder::create()->find($image));
    }

    /**
     * @return array<string, array{BinaryImage}>
     */
    public static function dataFindNothing(): array
    {
        return [
            'empty light image' => [new BinaryImage(50, 50, str_repeat('0', 2500))],
            'full dark image' => [new BinaryImage(50, 50, str_repeat('1', 2500))],
            'zero-size image' => [new BinaryImage(0, 0, '')],
            'one pixel' => [new BinaryImage(1, 1, '1')],
        ];
    }

    public function testFindOnlyOnePattern(): void
    {
        $matrix = QrImageFactory::matrix('HELLO');
        $image = QrImageFactory::binarize(QrImageFactory::render($matrix, 4, 4));
        // keep the top left finder pattern only
        $pixels = '';
        for ($y = 0; $y < $image->height(); $y++) {
            for ($x = 0; $x < $image->width(); $x++) {
                $pixels .= ($x < 50 && $y < 50 && $image->isDark($x, $y)) ? '1' : '0';
            }
        }

        $this->assertSame(
            [],
            FinderPatternFinder::create()->find(new BinaryImage($image->width(), $image->height(), $pixels))
        );
    }

    #[DataProvider('dataFindIgnoresAlignmentPatterns')]
    public function testFindIgnoresAlignmentPatterns(int $moduleSize): void
    {
        // three alignment patterns (5 x 5 modules, ratio 1:1:1:1:1), placed like the corners of a symbol
        $image = self::draw([[20, 20], [50, 20], [20, 50]], 5, 1, $moduleSize);

        $this->assertSame([], FinderPatternFinder::create()->find($image));
    }

    /**
     * @return array<string, array{int}>
     */
    public static function dataFindIgnoresAlignmentPatterns(): array
    {
        return [
            'modules of 3 pixels' => [3],
            'modules of 6 pixels' => [6],
        ];
    }

    public function testFindRanksTheTriples(): void
    {
        // the three corners of a square of 30 modules, and a fourth finder pattern off its last corner
        $image = self::draw([[10, 10], [40, 10], [10, 40], [46, 43]], 7, 3, 3);

        $triples = FinderPatternFinder::create()->find($image);

        $this->assertGreaterThan(1, count($triples));
        $this->assertLessThanOrEqual(3, count($triples));
        $centers = array_map(
            fn(FinderPattern $pattern): array => [$pattern->center()->x(), $pattern->center()->y()],
            $triples[0]
        );
        // top left, top right, bottom left: centers of the 7 x 7 module patterns, in pixels
        $this->assertEqualsWithDelta([[40.5, 40.5], [130.5, 40.5], [40.5, 130.5]], $centers, 1.0);
    }

    /**
     * Draws square patterns (a dark ring, a light ring and a dark center) on a light image of 60 x 60 modules.
     *
     * @param list<array{int, int}> $origins module of the top left corner of each pattern
     * @param int $side side of the patterns, in modules
     * @param int $center side of their dark center, in modules
     */
    private static function draw(array $origins, int $side, int $center, int $moduleSize): BinaryImage
    {
        $width = 60 * $moduleSize;
        $pixels = str_repeat('0', $width * $width);
        foreach ($origins as [$col, $row]) {
            for ($y = 0; $y < $side * $moduleSize; $y++) {
                for ($x = 0; $x < $side * $moduleSize; $x++) {
                    $dx = intdiv($x, $moduleSize);
                    $dy = intdiv($y, $moduleSize);
                    // distance to the border of the pattern, in modules
                    $depth = min($dx, $dy, $side - 1 - $dx, $side - 1 - $dy);
                    if ($depth === 0 || $depth >= ($side - $center) / 2) {
                        $pixels[($row * $moduleSize + $y) * $width + $col * $moduleSize + $x] = '1';
                    }
                }
            }
        }

        return new BinaryImage($width, $width, $pixels);
    }
}
