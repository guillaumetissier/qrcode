<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests;

use GdImage;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\QrCodeDecoder;
use Guillaumetissier\QrCode\Tests\Support\QrImageFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Round trips: a QR code is rendered as a synthetic photo, then decoded back into its text.
 */
class QrCodeDecoderPhotoTest extends TestCase
{
    private const SHORT = 'HELLO WORLD 1234567890';

    #[DataProvider('dataDecodePhoto')]
    public function testDecodePhoto(
        string $text,
        int $version,
        int $side,
        float $pixelsPerModule,
        float $top = 1.0,
        float $angle = 0.0,
        float $darkest = 1.0,
        float $shadow = 1.0,
        int $blur = 0,
        int $noise = 0,
        ?int $jpegQuality = null
    ): void {
        $matrix = QrImageFactory::matrix($text, ErrorCorrectionLevel::MEDIUM);
        $corners = QrImageFactory::corners($matrix, $side, $side, $pixelsPerModule, $top, $angle);
        $image = QrImageFactory::photo(
            $matrix,
            $corners,
            $side,
            $side,
            darkest: $darkest,
            shadow: $shadow,
            blur: $blur,
            noise: $noise,
            jpegQuality: $jpegQuality
        );

        $decoded = QrCodeDecoder::create()->withImage($image)->decode();

        $this->assertSame($text, $decoded->text());
        $this->assertSame($version, $decoded->version()->value);
    }

    /**
     * @return array<string, array{
     *     0: string, 1: int, 2: int, 3: float, 4?: float, 5?: float, 6?: float, 7?: float, 8?: int, 9?: int, 10?: int
     * }>
     */
    public static function dataDecodePhoto(): array
    {
        $long = str_repeat('decoder ', 15);

        return [
            'perspective 0.7, version 2' => [self::SHORT, 2, 300, 6.0, 0.7, 12.0],
            'perspective 0.6, version 4' => [str_repeat('decoder ', 7), 4, 320, 6.0, 0.6, -20.0],
            'perspective 0.7, version 7' => [$long, 7, 400, 5.0, 0.7, 8.0],
            'uneven lighting' => [self::SHORT, 2, 300, 6.0, 1.0, 0.0, 0.3],
            'shadow' => [self::SHORT, 2, 300, 6.0, 1.0, 0.0, 1.0, 0.5],
            'blur' => [self::SHORT, 2, 300, 6.0, 1.0, 5.0, 1.0, 1.0, 1],
            'noise' => [self::SHORT, 2, 300, 6.0, 1.0, 5.0, 1.0, 1.0, 0, 30],
            'JPEG quality 40' => [self::SHORT, 2, 300, 6.0, 1.0, 5.0, 1.0, 1.0, 0, 0, 40],
            'combined, version 10' => [str_repeat('decoder ', 26), 10, 420, 5.0, 0.8, 7.0, 0.6, 0.7, 1, 10, 70],
        ];
    }

    /**
     * An image larger than 1600 pixels is first read reduced.
     */
    public function testDecodeSymbolInALargeImage(): void
    {
        $matrix = QrImageFactory::matrix(self::SHORT, ErrorCorrectionLevel::MEDIUM);
        $photo = QrImageFactory::photo($matrix, QrImageFactory::corners($matrix, 300, 300, 6.0, 0.8, 5.0), 300, 300);
        $image = imagecreatetruecolor(2400, 1800);
        $this->assertInstanceOf(GdImage::class, $image);
        // the grey of the background of the photo
        imagefill($image, 0, 0, 0x8C8C8C);
        imagecopy($image, $photo, 1500, 900, 0, 0, 300, 300);

        $decoded = QrCodeDecoder::create()->withImage($image)->decode();

        $this->assertSame(self::SHORT, $decoded->text());
    }
}
