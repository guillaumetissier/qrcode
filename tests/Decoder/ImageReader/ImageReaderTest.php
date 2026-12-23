<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\ImageReader;

use GdImage;
use Guillaumetissier\QrCode\Decoder\ImageReader\ImageReader;
use Guillaumetissier\QrCode\Exception\DecodingException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ImageReaderTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        $this->tempFiles = [];
    }

    #[DataProvider('dataReadLuminance')]
    public function testReadLuminance(int $color, int $expectedLuminance): void
    {
        $image = imagecreatetruecolor(1, 1);
        $this->assertInstanceOf(GdImage::class, $image);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagesetpixel($image, 0, 0, $color);

        $luminanceImage = ImageReader::create()->read($image);

        $this->assertSame(1, $luminanceImage->width());
        $this->assertSame(1, $luminanceImage->height());
        $this->assertSame($expectedLuminance, $luminanceImage->luminance(0, 0));
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function dataReadLuminance(): array
    {
        return [
            'black' => [0x000000, 0],
            'white' => [0xFFFFFF, 255],
            'gray' => [0x808080, 128],
            'red (BT.601)' => [0xFF0000, intdiv(299 * 255, 1000)],
            'green (BT.601)' => [0x00FF00, intdiv(587 * 255, 1000)],
            'blue (BT.601)' => [0x0000FF, intdiv(114 * 255, 1000)],
            'colour (BT.601)' => [0x336699, intdiv(299 * 0x33 + 587 * 0x66 + 114 * 0x99, 1000)],
            'fully transparent black is white' => [0x7F000000, 255],
            'fully transparent red is white' => [0x7FFF0000, 255],
            'opaque with alpha 0' => [0x00000000, 0],
        ];
    }

    public function testReadSeveralPixels(): void
    {
        $image = imagecreatetruecolor(3, 2);
        $this->assertInstanceOf(GdImage::class, $image);
        imagesetpixel($image, 0, 0, 0xFFFFFF);
        imagesetpixel($image, 1, 0, 0x000000);
        imagesetpixel($image, 2, 0, 0x808080);
        imagesetpixel($image, 0, 1, 0x000000);
        imagesetpixel($image, 1, 1, 0xFFFFFF);
        imagesetpixel($image, 2, 1, 0x000000);

        $luminanceImage = ImageReader::create()->read($image);

        $this->assertSame(3, $luminanceImage->width());
        $this->assertSame(2, $luminanceImage->height());
        $this->assertSame([255, 0, 128, 0, 255, 0], $luminanceImage->luminances());
        $this->assertSame(128, $luminanceImage->luminance(2, 0));
        $this->assertSame(255, $luminanceImage->luminance(1, 1));
    }

    public function testReadPaletteImage(): void
    {
        $image = imagecreate(2, 1);
        $this->assertInstanceOf(GdImage::class, $image);
        imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        $this->assertIsInt($black);
        imagesetpixel($image, 1, 0, $black);

        $luminanceImage = ImageReader::create()->read($image);

        $this->assertSame([255, 0], $luminanceImage->luminances());
        // the image of the caller is left as it was
        $this->assertFalse(imageistruecolor($image));
        $this->assertSame(2, imagesx($image));
        $this->assertSame($black, imagecolorat($image, 1, 0));
    }

    #[DataProvider('dataReadTransparentPaletteImage')]
    public function testReadTransparentPaletteImage(bool $fromFile): void
    {
        $image = imagecreate(2, 1);
        $this->assertInstanceOf(GdImage::class, $image);
        $transparent = imagecolorallocate($image, 0, 0, 0);
        $this->assertIsInt($transparent);
        imagecolortransparent($image, $transparent);
        $black = imagecolorallocate($image, 0, 0, 0);
        $this->assertIsInt($black);
        imagesetpixel($image, 1, 0, $black);
        $input = $image;
        if ($fromFile) {
            $input = $this->tempFile();
            imagegif($image, $input);
        }

        $luminanceImage = ImageReader::create()->read($input);

        // the transparent color is composed on white, even though it is black
        $this->assertSame([255, 0], $luminanceImage->luminances());
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function dataReadTransparentPaletteImage(): array
    {
        return [
            'GD image' => [false],
            'GIF file' => [true],
        ];
    }

    #[DataProvider('dataReadFile')]
    public function testReadFile(string $format): void
    {
        $image = imagecreatetruecolor(2, 2);
        $this->assertInstanceOf(GdImage::class, $image);
        imagefill($image, 0, 0, 0xFFFFFF);
        imagesetpixel($image, 0, 0, 0x000000);
        imagesetpixel($image, 1, 1, 0x000000);
        $file = $this->tempFile();
        match ($format) {
            'png' => imagepng($image, $file),
            'bmp' => imagebmp($image, $file),
            default => throw new RuntimeException("Unknown format $format"),
        };

        $luminanceImage = ImageReader::create()->read($file);

        $this->assertSame(2, $luminanceImage->width());
        $this->assertSame(2, $luminanceImage->height());
        $this->assertSame([0, 255, 255, 0], $luminanceImage->luminances());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function dataReadFile(): array
    {
        return [
            'PNG' => ['png'],
            'BMP' => ['bmp'],
        ];
    }

    #[DataProvider('dataReadUnreadableImage')]
    public function testReadUnreadableImage(?string $content, string $expectedMessage): void
    {
        $path = $this->tempFile();
        if ($content !== null) {
            file_put_contents($path, $content);
        } else {
            unlink($path);
        }

        $this->expectException(DecodingException::class);
        $this->expectExceptionMessage(sprintf($expectedMessage, $path));

        ImageReader::create()->read($path);
    }

    /**
     * @return array<string, array{string|null, string}>
     */
    public static function dataReadUnreadableImage(): array
    {
        $unreadable = 'The image file "%s" cannot be read: it is not a PNG, JPEG, GIF, WebP or BMP file.';

        return [
            'missing file' => [null, 'The image file "%s" does not exist.'],
            'text file' => ['this is not an image', $unreadable],
            'empty file' => ['', $unreadable],
            'truncated PNG signature' => ["\x89PNG\r\n\x1a\n", $unreadable],
        ];
    }

    /**
     * @param list<array{int, int}> $expectedSizes
     */
    #[DataProvider('dataReadAtScales')]
    public function testReadAtScales(int $width, int $height, int $maxSide, array $expectedSizes): void
    {
        $image = imagecreatetruecolor(max(1, $width), max(1, $height));
        $this->assertInstanceOf(GdImage::class, $image);
        imagefill($image, 0, 0, 0x808080);

        $sizes = [];
        foreach (ImageReader::create()->readAtScales($image, $maxSide) as $luminanceImage) {
            $sizes[] = [$luminanceImage->width(), $luminanceImage->height()];
            $this->assertSame(128, $luminanceImage->luminance(0, 0));
        }

        $this->assertSame($expectedSizes, $sizes);
    }

    /**
     * @return array<string, array{int, int, int, list<array{int, int}>}>
     */
    public static function dataReadAtScales(): array
    {
        return [
            'wider than the limit' => [200, 100, 50, [[50, 25], [200, 100]]],
            'higher than the limit' => [100, 200, 50, [[25, 50], [100, 200]]],
            'side equal to the limit' => [50, 40, 50, [[50, 40]]],
            'smaller than the limit' => [20, 10, 50, [[20, 10]]],
            'very thin: the reduced side is 1 pixel at least' => [1000, 1, 10, [[10, 1], [1000, 1]]],
        ];
    }

    public function testReadAtScalesMissingFile(): void
    {
        $this->expectException(DecodingException::class);
        $this->expectExceptionMessage('does not exist');

        ImageReader::create()->readAtScales(sys_get_temp_dir() . '/qrcode-missing-image.png', 100)->current();
    }

    public function testReadDirectory(): void
    {
        $this->expectException(DecodingException::class);

        ImageReader::create()->read(sys_get_temp_dir());
    }

    private function tempFile(): string
    {
        $file = tempnam(sys_get_temp_dir(), 'qrt');
        if ($file === false) {
            throw new RuntimeException('Cannot create a temporary file');
        }
        $this->tempFiles[] = $file;

        return $file;
    }
}
