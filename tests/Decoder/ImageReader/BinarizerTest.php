<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\ImageReader;

use Guillaumetissier\QrCode\Decoder\ImageReader\Binarizer;
use Guillaumetissier\QrCode\Decoder\ImageReader\BinaryImage;
use Guillaumetissier\QrCode\Decoder\ImageReader\LuminanceImage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BinarizerTest extends TestCase
{
    /**
     * @param list<int> $luminances
     */
    #[DataProvider('dataOtsuThreshold')]
    public function testOtsuThreshold(array $luminances, int $minThreshold, int $maxThreshold): void
    {
        $threshold = Binarizer::create()->otsuThreshold(pack('C*', ...$luminances));

        $this->assertGreaterThanOrEqual($minThreshold, $threshold);
        $this->assertLessThanOrEqual($maxThreshold, $threshold);
    }

    /**
     * @return array<string, array{list<int>, int, int}>
     */
    public static function dataOtsuThreshold(): array
    {
        return [
            'two levels, black and white' => [array_merge(array_fill(0, 10, 0), array_fill(0, 10, 255)), 127, 127],
            'two clusters' => [
                array_merge(range(10, 30), range(220, 240), range(10, 30), range(220, 240)),
                30,
                219,
            ],
            'unbalanced classes' => [array_merge(array_fill(0, 90, 255), array_fill(0, 5, 0)), 0, 254],
            'two gray levels' => [array_merge(array_fill(0, 5, 100), array_fill(0, 5, 200)), 100, 199],
            'single level' => [array_fill(0, 4, 128), 0, 255],
            'empty' => [[], 0, 255],
        ];
    }

    public function testOtsuThresholdIsTheMiddleOfThePlateau(): void
    {
        $luminances = array_merge(array_fill(0, 5, 100), array_fill(0, 5, 200));

        // every threshold from 100 to 199 separates the classes in the same way
        $this->assertSame(149, Binarizer::create()->otsuThreshold(pack('C*', ...$luminances)));
    }

    /**
     * @param list<int> $luminances
     */
    #[DataProvider('dataBinarize')]
    public function testBinarize(int $width, int $height, array $luminances, string $expected): void
    {
        $binary = Binarizer::create()->binarize(new LuminanceImage($width, $height, pack('C*', ...$luminances)));

        $this->assertSame($width, $binary->width());
        $this->assertSame($height, $binary->height());
        $actual = '';
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $actual .= $binary->isDark($x, $y) ? '1' : '0';
            }
        }
        $this->assertSame($expected, $actual);
    }

    /**
     * @return array<string, array{int, int, list<int>, string}>
     */
    public static function dataBinarize(): array
    {
        return [
            'black and white' => [2, 2, [0, 255, 255, 0], '1001'],
            'dark pixels are the dark cluster' => [3, 1, [20, 230, 15], '101'],
            'grays around the threshold' => [4, 1, [40, 100, 160, 250], '1100'],
            'a uniform light pixel' => [1, 1, [255], '0'],
        ];
    }

    #[DataProvider('dataBinarizeLocallyUniform')]
    public function testBinarizeLocallyUniform(int $width, int $height, int $luminance): void
    {
        $image = new LuminanceImage($width, $height, str_repeat(chr($luminance & 0xFF), $width * $height));

        $binary = Binarizer::create()->binarizeLocally($image);

        $this->assertSame($width, $binary->width());
        $this->assertSame($height, $binary->height());
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $this->assertFalse($binary->isDark($x, $y), "pixel ($x, $y)");
            }
        }
    }

    /**
     * @return array<string, array{int, int, int}>
     */
    public static function dataBinarizeLocallyUniform(): array
    {
        return [
            'white' => [32, 32, 255],
            'dim paper' => [32, 32, 60],
            'size that is not a multiple of the blocks' => [21, 13, 200],
            'smaller than a block' => [3, 2, 128],
        ];
    }

    #[DataProvider('dataBinarizeLocallyUnevenLighting')]
    public function testBinarizeLocallyUnevenLighting(int $width, int $height): void
    {
        // a checkerboard of modules of 6 pixels, lit from 100 % at the left to 25 % at the right: the paper there
        // (60) is darker than the ink at the left (80).
        $bytes = '';
        $expected = '';
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $dark = (intdiv($x, 6) + intdiv($y, 6)) % 2 === 0;
                $lighting = 1.0 - 0.75 * $x / ($width - 1);
                $bytes .= chr((int) round(($dark ? 80 : 240) * $lighting) & 0xFF);
                $expected .= $dark ? '1' : '0';
            }
        }
        $image = new LuminanceImage($width, $height, $bytes);
        $binarizer = Binarizer::create();

        $local = $binarizer->binarizeLocally($image);
        $global = $binarizer->binarize($image);

        $this->assertSame($expected, self::pixels($local));
        $this->assertNotSame($expected, self::pixels($global));
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function dataBinarizeLocallyUnevenLighting(): array
    {
        return [
            'size that is a multiple of the blocks' => [160, 64],
            'last blocks of rows and columns narrower' => [157, 61],
        ];
    }

    #[DataProvider('dataBinarizeLocallyEmpty')]
    public function testBinarizeLocallyEmpty(int $width, int $height): void
    {
        $binary = Binarizer::create()->binarizeLocally(new LuminanceImage($width, $height, ''));

        $this->assertSame($width, $binary->width());
        $this->assertSame($height, $binary->height());
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function dataBinarizeLocallyEmpty(): array
    {
        return [
            'no pixel' => [0, 0],
            'no width' => [0, 5],
            'no height' => [5, 0],
        ];
    }

    private static function pixels(BinaryImage $image): string
    {
        $pixels = '';
        for ($y = 0; $y < $image->height(); $y++) {
            for ($x = 0; $x < $image->width(); $x++) {
                $pixels .= $image->isDark($x, $y) ? '1' : '0';
            }
        }

        return $pixels;
    }
}
