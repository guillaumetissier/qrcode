<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Decoder\ImageReader\BinaryImage;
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

        $this->assertNotNull($patterns);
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
        foreach ($patterns as $index => $pattern) {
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
        $this->assertNull(FinderPatternFinder::create()->find($image));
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

        $this->assertNull(
            FinderPatternFinder::create()->find(new BinaryImage($image->width(), $image->height(), $pixels))
        );
    }
}
