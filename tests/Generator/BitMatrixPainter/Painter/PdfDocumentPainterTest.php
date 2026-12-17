<?php

namespace Guillaumetissier\QrCode\Tests\Generator\BitMatrixPainter\Painter;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas\CanvasInterface;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas\PdfDocument;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Painter\PdfDocumentPainter;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Exception\NoDataException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PdfDocumentPainterTest extends TestCase
{
    public function testWithScaleThrowsExceptionForZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Scale must be a positive integer');

        (new PdfDocumentPainter())->withScale(0);
    }

    public function testPaintThrowsExceptionWhenCanvasNotSet(): void
    {
        $this->expectException(MissingInfoException::class);

        (new PdfDocumentPainter())->paint(BitMatrix::zeros(21, 4));
    }

    public function testPaintThrowsExceptionForEmptyMatrix(): void
    {
        $this->expectException(NoDataException::class);

        (new PdfDocumentPainter())
            ->withCanvas($this->createMock(CanvasInterface::class))
            ->paint(BitMatrix::zeros(0));
    }

    /**
     * On a canvas which is not a PDF page, each dark module is a square of `scale` units,
     * whose corners are given to paintRectangle().
     *
     * @param list<list<int>> $matrix
     * @param list<array{int, int, int, int}> $expectedRectangles
     */
    #[DataProvider('dataPaint')]
    public function testPaint(array $matrix, int $margin, int $scale, array $expectedRectangles): void
    {
        $rectangles = [];
        $canvas = $this->createMock(CanvasInterface::class);
        $canvas->method('paintRectangle')->willReturnCallback(
            function (string $color, int $x1, int $y1, int $x2, int $y2) use (&$rectangles): bool {
                $this->assertSame('black', $color);
                $rectangles[] = [$x1, $y1, $x2, $y2];

                return true;
            }
        );

        (new PdfDocumentPainter())
            ->withCanvas($canvas)
            ->withScale($scale)
            ->paint(BitMatrix::fromArray($matrix, $margin));

        $this->assertSame($expectedRectangles, $rectangles);
    }

    /**
     * @return array<string, array{list<list<int>>, int, int, list<array{int, int, int, int}>}>
     */
    public static function dataPaint(): array
    {
        $matrix = [
            [0, 0, 0, 0],
            [0, 1, 0, 0],
            [0, 0, 1, 0],
            [0, 0, 0, 0],
        ];

        return [
            'scale 10' => [$matrix, 1, 10, [[10, 10, 20, 20], [20, 20, 30, 30]]],
            'scale 3' => [$matrix, 1, 3, [[3, 3, 6, 6], [6, 6, 9, 9]]],
            'no dark module' => [[[0, 0], [0, 0]], 0, 10, []],
        ];
    }

    /**
     * On an A4 page (210 x 297 mm, 10 mm margin), the module size is at most `scale` millimetres,
     * reduced so that the symbol fits in 190 mm, and the symbol is centred.
     * Only the top-left module of the symbol (inside the 4-module quiet zone) is dark.
     */
    #[DataProvider('dataPaintOnPdfPage')]
    public function testPaintOnPdfPage(int $size, int $scale, string $expectedRectangle): void
    {
        $matrix = BitMatrix::zeros($size, 4);
        $matrix->setValue(Position::fromTopLeft(0, 0), 1);
        $pdf = PdfDocument::createA4();

        (new PdfDocumentPainter())->withCanvas($pdf)->withScale($scale)->paint($matrix);

        $expectedStream = "0 0 0 rg\n$expectedRectangle re f";
        $this->assertStringContainsString(
            sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($expectedStream), $expectedStream),
            $pdf->render()
        );
    }

    /**
     * @return array<string, array{int, int, string}>
     */
    public static function dataPaintOnPdfPage(): array
    {
        return [
            // 29 modules: 10 mm would not fit, intdiv(190, 29) = 6 mm, symbol 174 mm at (18, 61)
            // module at (18 + 4 * 6, 61 + 4 * 6) = (42, 85) mm
            'version 1, scale 10 reduced to 6 mm' => [21, 10, '119.0551 583.937 17.0079 17.0079'],
            // 2 mm fits: symbol 58 mm at (76, 119), module at (84, 127) mm
            'version 1, scale 2 kept' => [21, 2, '238.1102 476.2205 5.6693 5.6693'],
            // 185 modules: 1 mm, symbol 185 mm at (12, 56), module at (16, 60) mm
            'version 40, 1 mm modules' => [177, 10, '45.3543 668.9764 2.8346 2.8346'],
        ];
    }
}
