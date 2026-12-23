<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Decoder\SymbolDetector\GridSampler;
use Guillaumetissier\QrCode\Decoder\SymbolDetector\PerspectiveTransform;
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
        $transform = PerspectiveTransform::fromQuadrilaterals(
            self::square(0, 0, $size),
            self::square($margin * $scale, $margin * $scale, $size * $scale)
        );

        $sampled = GridSampler::create()->sample($image, $transform, $size);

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

    public function testSampleInPerspective(): void
    {
        $matrix = QrImageFactory::matrix('HELLO');
        $size = $matrix->size();
        $corners = QrImageFactory::corners($matrix, 300, 300, 6.0, 0.7, 15.0);
        $image = QrImageFactory::binarize(QrImageFactory::photo($matrix, $corners, 300, 300));
        // the corners are those of the quiet zone, 4 modules around the symbol
        $transform = PerspectiveTransform::fromQuadrilaterals(self::square(-4, -4, $size + 8), $corners);

        $sampled = GridSampler::create()->sample($image, $transform, $size);

        $this->assertSame($matrix->toArray(), $sampled->toArray());
    }

    public function testSampleOutsideTheImageIsLight(): void
    {
        $matrix = QrImageFactory::matrix('HELLO');
        $image = QrImageFactory::binarize(QrImageFactory::render($matrix, 2, 0));

        // a symbol far away from the image: nothing is dark
        $transform = PerspectiveTransform::fromQuadrilaterals(self::square(0, 0, 21), self::square(1000, 1000, 42));

        $sampled = GridSampler::create()->sample($image, $transform, 21);

        $this->assertSame(array_fill(0, 21, array_fill(0, 21, 0)), $sampled->toArray());
    }

    /**
     * @return array{Point, Point, Point, Point}
     */
    private static function square(float $x, float $y, float $side): array
    {
        return [
            new Point($x, $y),
            new Point($x + $side, $y),
            new Point($x + $side, $y + $side),
            new Point($x, $y + $side),
        ];
    }
}
