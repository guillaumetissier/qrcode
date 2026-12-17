<?php

namespace Guillaumetissier\QrCode\Tests\Generator\BitMatrixPainter\Canvas;

use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas\PdfDocument;
use Guillaumetissier\QrCode\Generator\Commands\Output\OutputOptionsInterface;
use Guillaumetissier\QrCode\Exception\ColorException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PdfDocumentTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/qrcode_pdf_tests_' . uniqid();
        mkdir($this->tempDir);
    }

    protected function tearDown(): void
    {
        // Cleanup temp files
        if (is_dir($this->tempDir)) {
            $files = glob($this->tempDir . '/*');
            if (false !== $files) {
                foreach ($files as $file) {
                    if (is_file($file)) {
                        unlink($file);
                    }
                }
            }
            rmdir($this->tempDir);
        }
    }

    public function testCreateA4(): void
    {
        $pdf = PdfDocument::createA4();

        $this->assertInstanceOf(PdfDocument::class, $pdf);
        // A4 = 210 x 297 mm = 595.2756 x 841.8898 pt
        $this->assertStringContainsString('/MediaBox [0 0 595.2756 841.8898]', $pdf->render());
    }

    public function testCreateLetter(): void
    {
        $this->assertInstanceOf(PdfDocument::class, PdfDocument::createLetter());
    }

    public function testConstructorInitializesDefaultColors(): void
    {
        $pdf = PdfDocument::createA4();

        // Should not throw exception since black and white are initialized
        $result = $pdf->paintRectangle('black', 10, 10, 20, 20);
        $this->assertTrue($result);

        $result = $pdf->paintRectangle('white', 30, 30, 40, 40);
        $this->assertTrue($result);
    }

    public function testAddColorToPaletteReturnsFluentInterface(): void
    {
        $pdf = PdfDocument::createA4();

        $result = $pdf->addColorToPalette('red', 255, 0, 0);

        $this->assertSame($pdf, $result);
    }

    public function testAddColorToPaletteAllowsUsingNewColor(): void
    {
        $pdf = PdfDocument::createA4();

        $pdf->addColorToPalette('blue', 0, 0, 255);
        $result = $pdf->paintRectangle('blue', 0, 0, 50, 50);

        $this->assertTrue($result);
    }

    public function testAddMultipleCustomColors(): void
    {
        $pdf = PdfDocument::createA4();

        $pdf->addColorToPalette('red', 255, 0, 0)
            ->addColorToPalette('green', 0, 255, 0)
            ->addColorToPalette('blue', 0, 0, 255);

        $this->assertTrue($pdf->paintRectangle('red', 0, 0, 10, 10));
        $this->assertTrue($pdf->paintRectangle('green', 15, 0, 25, 10));
        $this->assertTrue($pdf->paintRectangle('blue', 30, 0, 40, 10));
    }

    public function testPaintRectangleThrowsExceptionForUnknownColor(): void
    {
        $pdf = PdfDocument::createA4();

        $this->expectException(ColorException::class);
        $this->expectExceptionMessage("Color 'nonexistent' not found in palette");

        $pdf->paintRectangle('nonexistent', 0, 0, 10, 10);
    }

    public function testPaintRectangleReturnsTrueOnSuccess(): void
    {
        $pdf = PdfDocument::createA4();

        $result = $pdf->paintRectangle('black', 10, 10, 20, 20);

        $this->assertTrue($result);
    }

    public function testPaintRectangleCalculatesWidthAndHeightCorrectly(): void
    {
        $pdf = PdfDocument::createA4();

        // Paint a rectangle from (10,10) to (50,30)
        // Width should be 40, height should be 20
        $result = $pdf->paintRectangle('black', 10, 10, 50, 30);

        $this->assertTrue($result);
    }

    public function testPaintMultipleRectangles(): void
    {
        $pdf = PdfDocument::createA4();

        $pdf->addColorToPalette('red', 255, 0, 0);

        $this->assertTrue($pdf->paintRectangle('black', 0, 0, 10, 10));
        $this->assertTrue($pdf->paintRectangle('white', 15, 0, 25, 10));
        $this->assertTrue($pdf->paintRectangle('red', 30, 0, 40, 10));
    }

    public function testOutputCreatesPdfFile(): void
    {
        $pdf = PdfDocument::createA4();
        $pdf->paintRectangle('black', 10, 10, 50, 50);

        $filename = $this->tempDir . '/test.pdf';

        $options = $this->createMock(OutputOptionsInterface::class);
        $options->method('contentType')->willReturn(null);
        $options->method('filename')->willReturn($filename);

        $result = $pdf->withOutputOptions($options)->output();

        $this->assertTrue($result);
        $this->assertFileExists($filename);

        // Verify it's a valid PDF (starts with %PDF)
        $content = file_get_contents($filename);
        $this->assertNotFalse($content);
        $this->assertStringStartsWith('%PDF', $content);
    }

    public function testOutputWithNullFilenameOutputsToStdout(): void
    {
        $pdf = PdfDocument::createA4();
        $pdf->paintRectangle('black', 10, 10, 50, 50);

        $options = $this->createMock(OutputOptionsInterface::class);
        $options->method('contentType')->willReturn(null);
        $options->method('filename')->willReturn(null);

        ob_start();
        $result = $pdf->withOutputOptions($options)->output();
        $output = ob_get_clean();

        $this->assertTrue($result);
        $this->assertNotEmpty($output);
        $this->assertStringStartsWith('%PDF', $output);
    }

    public function testOutputSendsContentTypeHeader(): void
    {
        if (!function_exists('xdebug_get_headers')) {
            $this->markTestSkipped('xdebug_get_headers not available');
        }

        $pdf = PdfDocument::createA4();
        $options = $this->createMock(OutputOptionsInterface::class);
        $options->method('contentType')->willReturn('application/pdf');
        $options->method('filename')->willReturn(null);

        ob_start();
        $pdf->withOutputOptions($options)->output();
        ob_get_clean();

        $headers = xdebug_get_headers();

        $this->assertContains('Content-Type: application/pdf', $headers);
    }

    public function testComplexDrawing(): void
    {
        $pdf = PdfDocument::createA4();

        // Create a checkerboard pattern
        $pdf->addColorToPalette('lightgray', 200, 200, 200);

        for ($x = 0; $x < 100; $x += 10) {
            for ($y = 0; $y < 100; $y += 10) {
                $color = (($x + $y) / 10) % 2 === 0 ? 'black' : 'lightgray';
                $pdf->paintRectangle($color, $x, $y, $x + 10, $y + 10);
            }
        }

        $filename = $this->tempDir . '/checkerboard.pdf';

        $options = $this->createMock(OutputOptionsInterface::class);
        $options->method('contentType')->willReturn(null);
        $options->method('filename')->willReturn($filename);

        $result = $pdf->withOutputOptions($options)->output();

        $this->assertTrue($result);
        $this->assertFileExists($filename);
        $this->assertGreaterThan(1000, filesize($filename)); // PDF should have reasonable size
    }

    /**
     * @param list<array{string, int, int, int, int}> $rectangles
     */
    #[DataProvider('dataRender')]
    public function testRender(array $rectangles, string $expectedStream): void
    {
        $pdf = PdfDocument::createA4();
        $pdf->addColorToPalette('red', 255, 0, 0);
        foreach ($rectangles as [$color, $x1, $y1, $x2, $y2]) {
            $pdf->paintRectangle($color, $x1, $y1, $x2, $y2);
        }

        $content = $pdf->render();

        $this->assertStringStartsWith('%PDF-1.4', $content);
        $this->assertStringEndsWith("%%EOF\n", $content);
        $this->assertStringContainsString(
            sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($expectedStream), $expectedStream),
            $content
        );
    }

    /**
     * Coordinates are in millimetres from the top-left corner; PDF uses points from the bottom-left corner
     * (1 mm = 2.8346 pt, A4 height = 297 mm).
     *
     * @return array<string, array{list<array{string, int, int, int, int}>, string}>
     */
    public static function dataRender(): array
    {
        return [
            'no rectangle' => [[], ''],
            'one black rectangle' => [
                [['black', 10, 20, 30, 50]],
                "0 0 0 rg\n28.3465 700.1575 56.6929 85.0394 re f",
            ],
            'the colour is set only when it changes' => [
                [['black', 0, 0, 10, 10], ['black', 10, 0, 20, 10], ['red', 20, 0, 30, 10]],
                "0 0 0 rg\n0 813.5433 28.3465 28.3465 re f\n28.3465 813.5433 28.3465 28.3465 re f\n" .
                "1 0 0 rg\n56.6929 813.5433 28.3465 28.3465 re f",
            ],
            'corners given in any order' => [
                [['black', 30, 50, 10, 20]],
                "0 0 0 rg\n28.3465 700.1575 56.6929 85.0394 re f",
            ],
        ];
    }

    public function testRenderCrossReferenceTable(): void
    {
        $pdf = PdfDocument::createA4();
        $pdf->paintRectangle('black', 10, 10, 50, 50);
        $content = $pdf->render();

        // startxref gives the offset of the xref table
        $this->assertSame(1, preg_match('/startxref\n(\d+)\n%%EOF\n$/', $content, $matches));
        $xrefOffset = (int)($matches[1] ?? -1);
        $this->assertSame("xref\n0 6\n", substr($content, $xrefOffset, 9));

        // each in-use entry gives the offset of its object
        $this->assertSame(5, preg_match_all('/^(\d{10}) 00000 n $/m', $content, $entries));
        foreach ($entries[1] as $index => $offset) {
            $objectNumber = $index + 1;
            $this->assertSame("$objectNumber 0 obj\n", substr($content, (int)$offset, strlen("$objectNumber 0 obj\n")));
        }
    }

    public function testRgbColorBoundaries(): void
    {
        $pdf = PdfDocument::createA4();

        // Test with boundary values
        $pdf->addColorToPalette('min', 0, 0, 0)
            ->addColorToPalette('max', 255, 255, 255)
            ->addColorToPalette('mixed', 128, 64, 192);

        $this->assertTrue($pdf->paintRectangle('min', 0, 0, 10, 10));
        $this->assertTrue($pdf->paintRectangle('max', 15, 0, 25, 10));
        $this->assertTrue($pdf->paintRectangle('mixed', 30, 0, 40, 10));
    }

    public function testOverlappingRectangles(): void
    {
        $pdf = PdfDocument::createA4();

        $pdf->addColorToPalette('red', 255, 0, 0);
        $pdf->addColorToPalette('blue', 0, 0, 255);

        // Draw overlapping rectangles
        $this->assertTrue($pdf->paintRectangle('red', 10, 10, 50, 50));
        $this->assertTrue($pdf->paintRectangle('blue', 30, 30, 70, 70));

        $filename = $this->tempDir . '/overlapping.pdf';

        $options = $this->createMock(OutputOptionsInterface::class);
        $options->method('contentType')->willReturn(null);
        $options->method('filename')->willReturn($filename);

        $result = $pdf->withOutputOptions($options)->output();

        $this->assertTrue($result);
        $this->assertFileExists($filename);
    }

    public function testZeroSizeRectangle(): void
    {
        $pdf = PdfDocument::createA4();

        // Rectangle with same start and end points (zero size)
        $result = $pdf->paintRectangle('black', 10, 10, 10, 10);

        $this->assertTrue($result);
    }

    public function testNegativeCoordinates(): void
    {
        $pdf = PdfDocument::createA4();

        // Corners may lie outside the page: the rectangle is simply clipped
        // by the PDF viewer
        $result = $pdf->paintRectangle('black', -10, -10, 10, 10);

        $this->assertTrue($result);
    }
}
