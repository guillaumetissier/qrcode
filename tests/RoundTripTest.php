<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests;

use Guillaumetissier\QrCode\Decoder\Commands\DecodeQrCodeCommand;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\File\FileType;
use Guillaumetissier\QrCode\Generator\Commands\GenerateQrCodeCommand;
use Guillaumetissier\QrCode\Generator\Commands\Output\OutputOptions;
use Guillaumetissier\QrCode\QrCodeDecoder;
use Guillaumetissier\QrCode\QrCodeGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * End to end: a text is written to an image file by the generator, then read back by the decoder, which must give
 * the same text, for every data mode, error correction level and file format.
 */
class RoundTripTest extends TestCase
{
    private const TEXTS = [
        'numeric' => '0123456789012345678901234567890',
        'alphanumeric' => 'HELLO WORLD $%*+-./: 42',
        'byte' => 'Hello, world! https://github.com/guillaumetissier/qrcode?x=1&y=2',
        'UTF-8' => 'Café, naïve, Ελληνικά, 日本語 ✓',
        'long, ending with a space' => 'The quick brown fox jumps over the lazy dog. '
            . 'The quick brown fox jumps over the lazy dog. The quick brown fox jumps over the lazy dog. '
            . 'The quick brown fox jumps over the lazy dog. ',
    ];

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

    #[DataProvider('dataRoundTrip')]
    public function testRoundTrip(
        string $text,
        ErrorCorrectionLevel $errorCorrectionLevel,
        FileType $fileType,
        int $scale,
        int $quality
    ): void {
        $file = $this->tempFile(strtolower($fileType->name));
        QrCodeGenerator::create()
            ->withData($text)
            ->withErrorCorrectionLevel($errorCorrectionLevel)
            ->withOutputOptions(new OutputOptions([
                OutputOptions::FILENAME => $file,
                OutputOptions::FILETYPE => $fileType,
                OutputOptions::SCALE => $scale,
                OutputOptions::QUALITY => $quality,
            ]))
            ->generate();

        $decoded = QrCodeDecoder::create()->withImage($file)->decode();

        $this->assertSame($text, $decoded->text());
        $this->assertSame($errorCorrectionLevel, $decoded->errorCorrectionLevel());
    }

    /**
     * @return array<string, array{string, ErrorCorrectionLevel, FileType, int, int}>
     */
    public static function dataRoundTrip(): array
    {
        $files = [
            'PNG, 3 pixels per module' => [FileType::PNG, 3, 80],
            'JPEG, quality 80' => [FileType::JPG, 10, 80],
            'JPEG, quality 30, 4 pixels per module' => [FileType::JPG, 4, 30],
        ];
        $cases = [];
        foreach (self::TEXTS as $textName => $text) {
            foreach (ErrorCorrectionLevel::cases() as $errorCorrectionLevel) {
                foreach ($files as $fileName => [$fileType, $scale, $quality]) {
                    $cases["$textName, level {$errorCorrectionLevel->name}, $fileName"] = [
                        $text,
                        $errorCorrectionLevel,
                        $fileType,
                        $scale,
                        $quality,
                    ];
                }
            }
        }

        return $cases;
    }

    /**
     * The same round trip through the console commands, as a user runs them.
     */
    #[DataProvider('dataRoundTripThroughTheCommands')]
    public function testRoundTripThroughTheCommands(string $text, string $errorCorrectionLevel, string $extension): void
    {
        $file = $this->tempFile($extension);
        $generator = new CommandTester(new GenerateQrCodeCommand());
        $generator->execute(['--txt' => $text, '--out' => $file, '--ecl' => $errorCorrectionLevel]);
        $generator->assertCommandIsSuccessful();

        $decoder = new CommandTester(new DecodeQrCodeCommand());
        $status = $decoder->execute(['--in' => $file]);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertSame($text . PHP_EOL, $decoder->getDisplay());
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function dataRoundTripThroughTheCommands(): array
    {
        return [
            'level L, PNG' => [self::TEXTS['byte'], 'L', 'png'],
            'level M, JPEG' => [self::TEXTS['alphanumeric'], 'M', 'jpg'],
            'level Q, PNG' => [self::TEXTS['UTF-8'], 'Q', 'png'],
            'level H, JPEG' => [self::TEXTS['long, ending with a space'], 'H', 'jpg'],
        ];
    }

    private function tempFile(string $extension): string
    {
        $file = tempnam(sys_get_temp_dir(), 'qrt');
        if ($file === false) {
            throw new RuntimeException('Cannot create a temporary file');
        }
        $this->tempFiles[] = $file;
        $this->tempFiles[] = "$file.$extension";

        return "$file.$extension";
    }
}
