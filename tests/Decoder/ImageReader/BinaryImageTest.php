<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\ImageReader;

use Guillaumetissier\QrCode\Decoder\ImageReader\BinaryImage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BinaryImageTest extends TestCase
{
    #[DataProvider('dataIsDark')]
    public function testIsDark(int $x, int $y, bool $expected): void
    {
        // 3 x 2 image: row 0 = dark light dark, row 1 = light dark light
        $image = new BinaryImage(3, 2, '101010');

        $this->assertSame($expected, $image->isDark($x, $y));
    }

    /**
     * @return array<string, array{int, int, bool}>
     */
    public static function dataIsDark(): array
    {
        return [
            'dark, top left' => [0, 0, true],
            'light, top middle' => [1, 0, false],
            'dark, top right' => [2, 0, true],
            'dark, bottom middle' => [1, 1, true],
            'light, bottom right' => [2, 1, false],
            'negative x' => [-1, 0, false],
            'negative y' => [0, -1, false],
            'x beyond the width' => [3, 0, false],
            'y beyond the height' => [0, 2, false],
            'far outside' => [100, 100, false],
        ];
    }

    #[DataProvider('dataInverted')]
    public function testInverted(int $width, int $height, string $pixels, string $expectedPixels): void
    {
        $image = new BinaryImage($width, $height, $pixels);

        $inverted = $image->inverted();

        $this->assertSame($width, $inverted->width());
        $this->assertSame($height, $inverted->height());
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $this->assertSame($expectedPixels[$y * $width + $x] === '1', $inverted->isDark($x, $y));
            }
        }
        // the original is not modified
        $this->assertSame($pixels[0] === '1', $image->isDark(0, 0));
    }

    /**
     * @return array<string, array{int, int, string, string}>
     */
    public static function dataInverted(): array
    {
        return [
            'mixed' => [3, 2, '101010', '010101'],
            'all dark' => [2, 2, '1111', '0000'],
            'all light' => [2, 2, '0000', '1111'],
            'single pixel' => [1, 1, '1', '0'],
        ];
    }

    public function testInvertedOutsideStaysLight(): void
    {
        $inverted = (new BinaryImage(1, 1, '1'))->inverted();

        $this->assertFalse($inverted->isDark(1, 0));
        $this->assertFalse($inverted->isDark(-1, 0));
    }
}
