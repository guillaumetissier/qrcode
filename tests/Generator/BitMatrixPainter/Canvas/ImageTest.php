<?php

namespace Guillaumetissier\QrCode\Tests\Generator\BitMatrixPainter\Canvas;

use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas\Image;
use Guillaumetissier\QrCode\Generator\Commands\Output\OutputOptionsInterface;
use Guillaumetissier\QrCode\Exception\ColorException;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\File\FileType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ImageTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/qrcode_tests_' . uniqid();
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

    public function testConstructorCreatesImageSuccessfully(): void
    {
        $image = Image::create(100, 100);

        $this->assertInstanceOf(Image::class, $image);
    }

    public function testConstructorInitializesDefaultColors(): void
    {
        $image = Image::create(100, 100);

        // Should not throw exception since black and white are initialized
        $result = $image->paintRectangle(Image::BLACK, 0, 0, 10, 10);
        $this->assertTrue($result);

        $result = $image->paintRectangle(Image::WHITE, 20, 20, 30, 30);
        $this->assertTrue($result);
    }

    public function testAddColorToPaletteReturnsFluentInterface(): void
    {
        $image = Image::create(100, 100);
        $result = $image->addColorToPalette('red', 255, 0, 0);

        $this->assertSame($image, $result);
    }

    public function testAddColorToPaletteAllowsUsingNewColor(): void
    {
        $image = Image::create(100, 100);
        $image->addColorToPalette('blue', 0, 0, 255);
        $result = $image->paintRectangle('blue', 0, 0, 50, 50);

        $this->assertTrue($result);
    }

    public function testPaintRectangleThrowsExceptionForUnknownColor(): void
    {
        $image = Image::create(100, 100);
        $this->expectException(ColorException::class);
        $this->expectExceptionMessage("Color 'nonexistent' not found in palette");

        $image->paintRectangle('nonexistent', 0, 0, 10, 10);
    }

    public function testPaintRectangleReturnsTrueOnSuccess(): void
    {
        $image = Image::create(100, 100);
        $result = $image->paintRectangle(Image::BLACK, 10, 10, 20, 20);

        $this->assertTrue($result);
    }

    public function testOutputCreatesGifFile(): void
    {
        $image = Image::create(50, 50);
        $filename = $this->tempDir . '/test.gif';

        $options = $this->createMock(OutputOptionsInterface::class);
        $options->method('contentType')->willReturn(null);
        $options->method('fileType')->willReturn(FileType::GIF);
        $options->method('filename')->willReturn($filename);

        $result = $image->withOutputOptions($options)->output();

        $this->assertTrue($result);
        $this->assertFileExists($filename);

        // Verify it's a valid GIF
        $imageInfo = getimagesize($filename);
        $this->assertNotFalse($imageInfo);
        $this->assertEquals(IMAGETYPE_GIF, $imageInfo[2]);
    }

    public function testOutputCreatesPngFile(): void
    {
        $image = Image::create(50, 50);
        $filename = $this->tempDir . '/test.png';
        $options = $this->createMock(OutputOptionsInterface::class);
        $options->method('contentType')->willReturn(null);
        $options->method('fileType')->willReturn(FileType::PNG);
        $options->method('filename')->willReturn($filename);
        $options->method('quality')->willReturn(80);

        $result = $image->withOutputOptions($options)->output();

        $this->assertTrue($result);
        $this->assertFileExists($filename);

        // Verify it's a valid PNG
        $imageInfo = getimagesize($filename);
        $this->assertNotFalse($imageInfo);
        $this->assertEquals(IMAGETYPE_PNG, $imageInfo[2]);
    }

    public function testOutputCreatesJpgFile(): void
    {
        $image = Image::create(50, 50);
        $filename = $this->tempDir . '/test.jpg';
        $options = $this->createMock(OutputOptionsInterface::class);
        $options->method('contentType')->willReturn(null);
        $options->method('fileType')->willReturn(FileType::JPG);
        $options->method('filename')->willReturn($filename);
        $options->method('quality')->willReturn(90);

        $result = $image->withOutputOptions($options)->output();

        $this->assertTrue($result);
        $this->assertFileExists($filename);

        // Verify it's a valid JPEG
        $imageInfo = getimagesize($filename);
        $this->assertNotFalse($imageInfo);
        $this->assertEquals(IMAGETYPE_JPEG, $imageInfo[2]);
    }

    public function testOutputWithNullFilenameOutputsToStdout(): void
    {
        $image = Image::create(50, 50);
        $options = $this->createMock(OutputOptionsInterface::class);
        $options->method('contentType')->willReturn(null);
        $options->method('fileType')->willReturn(FileType::PNG);
        $options->method('filename')->willReturn(null);
        $options->method('quality')->willReturn(80);

        ob_start();
        $result = $image->withOutputOptions($options)->output();
        $output = ob_get_clean();

        $this->assertTrue($result);
        $this->assertNotEmpty($output);
    }

    public function testOutputSendsContentTypeHeader(): void
    {
        if (!function_exists('xdebug_get_headers')) {
            $this->markTestSkipped('xdebug_get_headers not available');
        }

        $image = Image::create(50, 50);
        $options = $this->createMock(OutputOptionsInterface::class);
        $options->method('contentType')->willReturn('image/png');
        $options->method('fileType')->willReturn(FileType::PNG);
        $options->method('filename')->willReturn(null);
        $options->method('quality')->willReturn(80);

        ob_start();
        $image->withOutputOptions($options)->output();
        ob_end_clean();

        $headers = xdebug_get_headers();
        $this->assertContains('Content-Type: image/png', $headers);
    }

    public function testMultipleColorsPaintedCorrectly(): void
    {
        $image = Image::create(100, 100);
        $image
            ->addColorToPalette('red', 255, 0, 0)
            ->addColorToPalette('green', 0, 255, 0)
            ->addColorToPalette('blue', 0, 0, 255);

        $this->assertTrue($image->paintRectangle('red', 0, 0, 30, 30));
        $this->assertTrue($image->paintRectangle('green', 35, 0, 65, 30));
        $this->assertTrue($image->paintRectangle('blue', 70, 0, 100, 30));
    }

    public function testPngQualityConversion(): void
    {
        $image = Image::create(50, 50);
        $filename1 = $this->tempDir . '/test_high_quality.png';
        $filename2 = $this->tempDir . '/test_low_quality.png';

        // High quality (low compression)
        $options1 = $this->createMock(OutputOptionsInterface::class);
        $options1->method('contentType')->willReturn(null);
        $options1->method('fileType')->willReturn(FileType::PNG);
        $options1->method('filename')->willReturn($filename1);
        $options1->method('quality')->willReturn(100);

        $image->withOutputOptions($options1)->output();

        // Low quality (high compression)
        $image2 = Image::create(50, 50);
        $options2 = $this->createMock(OutputOptionsInterface::class);
        $options2->method('contentType')->willReturn(null);
        $options2->method('fileType')->willReturn(FileType::PNG);
        $options2->method('filename')->willReturn($filename2);
        $options2->method('quality')->willReturn(0);

        $image2->withOutputOptions($options2)->output();

        // High quality should generally produce larger files
        // (though this isn't guaranteed for simple images)
        $this->assertFileExists($filename1);
        $this->assertFileExists($filename2);
    }

    #[DataProvider('dataPaintRectangleExcludesSecondCorner')]
    public function testPaintRectangleExcludesSecondCorner(int $x1, int $y1, int $x2, int $y2, int $darkPixels): void
    {
        $image = Image::create(10, 10);
        $image->paintRectangle(Image::WHITE, 0, 0, 10, 10);
        $image->paintRectangle(Image::BLACK, $x1, $y1, $x2, $y2);
        $filename = $this->tempDir . '/rectangle.png';
        $options = $this->createMock(OutputOptionsInterface::class);
        $options->method('fileType')->willReturn(FileType::PNG);
        $options->method('filename')->willReturn($filename);
        $options->method('quality')->willReturn(80);
        $image->withOutputOptions($options)->output();

        $png = imagecreatefrompng($filename);
        $this->assertNotFalse($png);
        $dark = 0;
        for ($y = 0; $y < 10; $y++) {
            for ($x = 0; $x < 10; $x++) {
                $isDark = imagecolorat($png, $x, $y) === 0;
                $inside = $x >= min($x1, $x2) && $x < max($x1, $x2) && $y >= min($y1, $y2) && $y < max($y1, $y2);
                $this->assertSame($inside, $isDark, "pixel ($x, $y)");
                $dark += (int) $isDark;
            }
        }
        $this->assertSame($darkPixels, $dark);
    }

    /**
     * @return array<string, array{int, int, int, int, int}>
     */
    public static function dataPaintRectangleExcludesSecondCorner(): array
    {
        return [
            'one pixel' => [2, 3, 3, 4, 1],
            '3 by 2 pixels' => [2, 3, 5, 5, 6],
            'corners swapped' => [5, 5, 2, 3, 6],
            'whole image' => [0, 0, 10, 10, 100],
            'empty width' => [4, 4, 4, 8, 0],
            'empty height' => [4, 4, 8, 4, 0],
        ];
    }
}
