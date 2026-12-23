<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\ImageReader;

use Guillaumetissier\QrCode\Decoder\ImageReader\Binarizer;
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
}
