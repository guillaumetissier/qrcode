<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Decoder\SymbolDetector\FinderPattern;
use Guillaumetissier\QrCode\Decoder\SymbolDetector\GridSampler;
use Guillaumetissier\QrCode\Decoder\SymbolDetector\Point;
use Guillaumetissier\QrCode\Tests\Support\QrImageFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GridSamplerTest extends TestCase
{
    #[DataProvider('dataSample')]
    public function testSample(string $text, int $scale, int $margin): void
    {
        $matrix = QrImageFactory::matrix($text);
        $size = $matrix->size();
        $image = QrImageFactory::binarize(QrImageFactory::render($matrix, $scale, $margin));
        $near = ($margin + 3.5) * $scale;
        $far = ($margin + $size - 3.5) * $scale;

        $sampled = GridSampler::create()->sample(
            $image,
            new FinderPattern(new Point($near, $near), (float) $scale),
            new FinderPattern(new Point($far, $near), (float) $scale),
            new FinderPattern(new Point($near, $far), (float) $scale),
            $size
        );

        $this->assertSame($size, $sampled->size());
        $this->assertSame($matrix->toArray(), $sampled->toArray());
    }

    /**
     * @return array<string, array{string, int, int}>
     */
    public static function dataSample(): array
    {
        return [
            'version 1' => ['HELLO', 4, 4],
            'version 1, modules of 1 pixel' => ['HELLO', 1, 4],
            'version 4, no margin' => ['https://github.com/guillaumetissier/qrcode', 3, 0],
            'version 11 (alignment patterns, version info)' => [str_repeat('7', 300), 2, 2],
        ];
    }

    public function testSampleOutsideTheImageIsLight(): void
    {
        $matrix = QrImageFactory::matrix('HELLO');
        $image = QrImageFactory::binarize(QrImageFactory::render($matrix, 2, 0));

        // finder patterns far away from the image: nothing is dark
        $sampled = GridSampler::create()->sample(
            $image,
            new FinderPattern(new Point(1000, 1000), 2.0),
            new FinderPattern(new Point(1100, 1000), 2.0),
            new FinderPattern(new Point(1000, 1100), 2.0),
            21
        );

        $this->assertSame(array_fill(0, 21, array_fill(0, 21, 0)), $sampled->toArray());
    }
}
