<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests;

use GdImage;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\File\FileType;
use Guillaumetissier\QrCode\Generator\Commands\Output\OutputOptions;
use Guillaumetissier\QrCode\QrCodeDecoder;
use Guillaumetissier\QrCode\QrCodeGenerator;
use Guillaumetissier\QrCode\Tests\Support\QrImageFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Round trips: a QR code is rendered as an image, then decoded back into its text.
 */
class QrCodeDecoderImageTest extends TestCase
{
    private const URL = 'https://github.com/guillaumetissier/qrcode';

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

    #[DataProvider('dataDecodeRenderedImage')]
    public function testDecodeRenderedImage(
        string $text,
        ErrorCorrectionLevel $errorCorrectionLevel,
        int $scale,
        int $margin,
        int $foreground,
        int $background
    ): void {
        $matrix = QrImageFactory::matrix($text, $errorCorrectionLevel);
        $image = QrImageFactory::render($matrix, $scale, $margin, $foreground, $background);

        $decoded = QrCodeDecoder::create()->withImage($image)->decode();

        $this->assertSame($text, $decoded->text());
        $this->assertSame($errorCorrectionLevel, $decoded->errorCorrectionLevel());
        $this->assertSame(0, $decoded->numCorrectedCodewords());
    }

    /**
     * @return array<string, array{string, ErrorCorrectionLevel, int, int, int, int}>
     */
    public static function dataDecodeRenderedImage(): array
    {
        $low = ErrorCorrectionLevel::LOW;
        $high = ErrorCorrectionLevel::HIGH;

        return [
            'black on white' => [self::URL, $low, 4, 4, 0x000000, 0xFFFFFF],
            'no margin' => [self::URL, $low, 4, 0, 0x000000, 0xFFFFFF],
            'modules of 1 pixel' => [self::URL, $low, 1, 4, 0x000000, 0xFFFFFF],
            'wide margin' => ['HELLO WORLD', $high, 5, 10, 0x000000, 0xFFFFFF],
            'blue on yellow' => [self::URL, $low, 4, 4, 0x0000FF, 0xFFFF00],
            'white on black (inverted)' => [self::URL, $low, 4, 4, 0xFFFFFF, 0x000000],
            'dark gray on light gray' => ['HELLO', $high, 4, 4, 0x303030, 0xD0D0D0],
            'UTF-8 text' => ['Grüße é€ 日本', ErrorCorrectionLevel::QUARTILE, 4, 4, 0x000000, 0xFFFFFF],
        ];
    }

    #[DataProvider('dataDecodeScaledImage')]
    public function testDecodeScaledImage(string $text, int $renderScale, float $finalScale): void
    {
        $matrix = QrImageFactory::matrix($text);
        $margin = 4;
        $image = QrImageFactory::render($matrix, $renderScale, $margin);
        $width = (int) round(($matrix->size() + 2 * $margin) * $finalScale);
        $scaled = imagescale($image, $width);
        $this->assertInstanceOf(GdImage::class, $scaled);

        $decoded = QrCodeDecoder::create()->withImage($scaled)->decode();

        $this->assertSame($text, $decoded->text());
    }

    /**
     * @return array<string, array{string, int, float}>
     */
    public static function dataDecodeScaledImage(): array
    {
        return [
            'version 3, 3.7 pixels per module' => ['https://github.com/guillaumetissier', 10, 3.7],
            'version 10, downscaled to 2.4 pixels per module' => [str_repeat('7', 600), 8, 2.4],
        ];
    }

    #[DataProvider('dataDecodeRotatedImage')]
    public function testDecodeRotatedImage(string $text, int $scale, int $angle): void
    {
        $image = QrImageFactory::render(QrImageFactory::matrix($text), $scale, 4);
        $rotated = imagerotate($image, $angle, 0xFFFFFF);
        $this->assertInstanceOf(GdImage::class, $rotated);

        $decoded = QrCodeDecoder::create()->withImage($rotated)->decode();

        $this->assertSame($text, $decoded->text());
    }

    /**
     * @return array<string, array{string, int, int}>
     */
    public static function dataDecodeRotatedImage(): array
    {
        $cases = [];
        foreach ([10, 33, 45, -20, 90, 180, 270] as $angle) {
            $cases["version 3, rotated by $angle degrees"] = [self::URL, 4, $angle];
        }
        // around 45 degrees, the finder patterns of a version 1 symbol look closer to each other than their module
        // size measured along the image axes suggests
        foreach ([39, 42, 45, 48, 51] as $angle) {
            $cases["version 1, rotated by $angle degrees"] = ['HELLO', 6, $angle];
        }

        return $cases;
    }

    #[DataProvider('dataDecodeBigSymbol')]
    public function testDecodeBigSymbol(string $text, int $scale, bool $viaJpegFile, int $expectedVersion): void
    {
        $image = QrImageFactory::render(QrImageFactory::matrix($text), $scale, 4);
        if ($viaJpegFile) {
            $file = $this->tempFile();
            imagejpeg($image, $file, 60);
            $decoder = QrCodeDecoder::create()->withImage($file);
        } else {
            $decoder = QrCodeDecoder::create()->withImage($image);
        }

        $decoded = $decoder->decode();

        $this->assertSame($text, $decoded->text());
        $this->assertSame($expectedVersion, $decoded->version()->value);
    }

    /**
     * @return array<string, array{string, int, bool, int}>
     */
    public static function dataDecodeBigSymbol(): array
    {
        return [
            'version 40-ish, modules of 2 pixels' => [str_repeat('7', 5000), 2, false, 34],
            'long URL, JPEG quality 60' => [
                'https://example.com/a/very/long/path?with=query&and=parameters#and-a-fragment-' . str_repeat('x', 60),
                3,
                true,
                7,
            ],
        ];
    }

    public function testDecodeTransparentBackground(): void
    {
        $image = QrImageFactory::render(QrImageFactory::matrix(self::URL), 4, 4, 0x000000, 0x7FFFFFFF);

        $this->assertSame(self::URL, QrCodeDecoder::create()->withImage($image)->decode()->text());

        $file = $this->tempFile();
        imagepng($image, $file);

        $this->assertSame(self::URL, QrCodeDecoder::create()->withImage($file)->decode()->text());
    }

    public function testDecodeSymbolInALargerImage(): void
    {
        $symbol = QrImageFactory::render(QrImageFactory::matrix('HELLO WORLD'), 3, 2);
        $image = imagecreatetruecolor(600, 400);
        $this->assertInstanceOf(GdImage::class, $image);
        imagefill($image, 0, 0, 0xFFFFFF);
        imagecopy($image, $symbol, 230, 120, 0, 0, imagesx($symbol), imagesy($symbol));

        $decoded = QrCodeDecoder::create()->withImage($image)->decode();

        $this->assertSame('HELLO WORLD', $decoded->text());
    }

    #[DataProvider('dataDecodeImageFile')]
    public function testDecodeImageFile(FileType $fileType, int $scale): void
    {
        $file = $this->tempFile() . '.' . strtolower($fileType->name);
        $this->tempFiles[] = $file;
        QrCodeGenerator::create()
            ->withData(self::URL)
            ->withOutputOptions(new OutputOptions([
                OutputOptions::FILENAME => $file,
                OutputOptions::FILETYPE => $fileType,
                OutputOptions::SCALE => $scale,
            ]))
            ->generate();

        $decoded = QrCodeDecoder::create()->withImage($file)->decode();

        $this->assertSame(self::URL, $decoded->text());
        $this->assertSame(ErrorCorrectionLevel::LOW, $decoded->errorCorrectionLevel());
    }

    /**
     * @return array<string, array{FileType, int}>
     */
    public static function dataDecodeImageFile(): array
    {
        $cases = [];
        foreach ([FileType::PNG, FileType::JPG, FileType::GIF] as $fileType) {
            foreach ([2, 3, 5, 10] as $scale) {
                $cases["{$fileType->name}, scale $scale"] = [$fileType, $scale];
            }
        }

        return $cases;
    }

    public function testDecodeLogsThroughTheLogger(): void
    {
        $image = QrImageFactory::render(QrImageFactory::matrix('HELLO'), 4, 4);
        $logger = new class extends \Psr\Log\AbstractLogger {
            /** @var list<string> */
            public array $messages = [];

            public function log($level, \Stringable|string $message, array $context = []): void
            {
                $this->messages[] = (string) $message;
            }
        };

        QrCodeDecoder::create($logger, \Psr\Log\LogLevel::DEBUG)->withImage($image)->decode();

        $log = implode("\n", $logger->messages);
        $this->assertStringContainsString('Reading image', $log);
        $this->assertStringContainsString('Detecting QR code', $log);
        $this->assertStringContainsString('QR code was decoded', $log);
    }

    public function testDecodeLastSourceWins(): void
    {
        $image = QrImageFactory::render(QrImageFactory::matrix('FROM IMAGE'), 4, 4);
        $matrix = QrImageFactory::matrix('FROM MATRIX');

        $this->assertSame(
            'FROM MATRIX',
            QrCodeDecoder::create()->withImage($image)->withBitMatrix($matrix)->decode()->text()
        );
        $this->assertSame(
            'FROM IMAGE',
            QrCodeDecoder::create()->withBitMatrix($matrix)->withImage($image)->decode()->text()
        );
    }

    #[DataProvider('dataDecodeImageFailure')]
    public function testDecodeImageFailure(string $kind, string $expectedMessage): void
    {
        $decoder = QrCodeDecoder::create();
        if ($kind === 'blank') {
            $blank = imagecreatetruecolor(100, 100);
            $this->assertInstanceOf(GdImage::class, $blank);
            imagefill($blank, 0, 0, 0xFFFFFF);
            $decoder->withImage($blank);
        } elseif ($kind === 'missing') {
            $decoder->withImage(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'qrcode-missing-image.png');
        } else {
            $file = $this->tempFile();
            file_put_contents($file, 'not an image');
            $decoder->withImage($file);
        }

        $this->expectException(DecodingException::class);
        $this->expectExceptionMessage($expectedMessage);

        $decoder->decode();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function dataDecodeImageFailure(): array
    {
        return [
            'blank image' => ['blank', 'No QR code was found'],
            'missing file' => ['missing', 'does not exist'],
            'text file' => ['text', 'cannot be read'],
        ];
    }

    public function testDecodeWithoutImageNorMatrix(): void
    {
        $this->expectException(MissingInfoException::class);

        QrCodeDecoder::create()->decode();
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
