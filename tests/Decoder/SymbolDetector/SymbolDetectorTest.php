<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Decoder\ImageReader\BinaryImage;
use Guillaumetissier\QrCode\Decoder\SymbolDetector\SymbolDetector;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\QrCode\Tests\Support\QrImageFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SymbolDetectorTest extends TestCase
{
    #[DataProvider('dataDetect')]
    public function testDetect(string $text, int $scale, int $margin, bool $inverted, int $rotation): void
    {
        $matrix = QrImageFactory::matrix($text);
        $image = $inverted
            ? QrImageFactory::render($matrix, $scale, $margin, 0xFFFFFF, 0x000000)
            : QrImageFactory::render($matrix, $scale, $margin);
        if ($rotation !== 0) {
            $rotated = imagerotate($image, $rotation, $inverted ? 0x000000 : 0xFFFFFF);
            $this->assertNotFalse($rotated);
            $image = $rotated;
        }

        $detected = SymbolDetector::create()->detect(QrImageFactory::binarize($image));

        $this->assertSame($matrix->toArray(), $detected->toArray());
    }

    /**
     * @return array<string, array{string, int, int, bool, int}>
     */
    public static function dataDetect(): array
    {
        $url = 'https://github.com/guillaumetissier/qrcode';

        return [
            'version 1' => ['HELLO', 4, 4, false, 0],
            'version 4' => [$url, 3, 4, false, 0],
            'version 11' => [str_repeat('7', 300), 3, 4, false, 0],
            'no margin' => [$url, 4, 0, false, 0],
            'light modules on a dark background' => [$url, 4, 4, true, 0],
            'rotated by 90 degrees' => [$url, 4, 4, false, 90],
            'rotated by 180 degrees' => [$url, 4, 4, false, 180],
            'rotated by 270 degrees' => [$url, 4, 4, false, 270],
            'inverted and rotated by 90 degrees' => [$url, 4, 4, true, 90],
        ];
    }

    public function testCandidatesOfAPhotoInPerspective(): void
    {
        $matrix = QrImageFactory::matrix('HELLO WORLD 1234567890', ErrorCorrectionLevel::MEDIUM);
        $corners = QrImageFactory::corners($matrix, 320, 320, 6.0, 0.7, 10.0);
        $image = QrImageFactory::binarize(QrImageFactory::photo($matrix, $corners, 320, 320));

        $candidates = [];
        foreach (SymbolDetector::create()->candidates($image) as $candidate) {
            $candidates[] = $candidate->toArray();
        }

        $this->assertContains($matrix->toArray(), $candidates);
    }

    #[DataProvider('dataCandidatesLightOnDark')]
    public function testCandidatesLightOnDark(bool $lightOnDark, bool $found): void
    {
        $matrix = QrImageFactory::matrix('HELLO');
        $image = QrImageFactory::binarize(QrImageFactory::render($matrix, 4, 4, 0xFFFFFF, 0x000000));

        $candidates = SymbolDetector::create()->candidates($image, $lightOnDark);

        $this->assertSame($found, $candidates->valid());
        if ($found) {
            $this->assertSame($matrix->toArray(), $candidates->current()->toArray());
        }
    }

    /**
     * @return array<string, array{bool, bool}>
     */
    public static function dataCandidatesLightOnDark(): array
    {
        return [
            'colors swapped if nothing is found' => [true, true],
            'colors never swapped' => [false, false],
        ];
    }

    #[DataProvider('dataDetectNothing')]
    public function testDetectNothing(BinaryImage $image): void
    {
        $this->expectException(DecodingException::class);
        $this->expectExceptionMessage('No QR code was found in the image');

        SymbolDetector::create()->detect($image);
    }

    /**
     * @return array<string, array{BinaryImage}>
     */
    public static function dataDetectNothing(): array
    {
        return [
            'empty light image' => [new BinaryImage(60, 60, str_repeat('0', 3600))],
            'full dark image' => [new BinaryImage(60, 60, str_repeat('1', 3600))],
            'zero-size image' => [new BinaryImage(0, 0, '')],
        ];
    }
}
