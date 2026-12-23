<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Support;

use GdImage;
use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Decoder\ImageReader\BinaryImage;
use Guillaumetissier\QrCode\Decoder\ImageReader\Binarizer;
use Guillaumetissier\QrCode\Decoder\ImageReader\ImageReader;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\BitMatrixBuilder;
use Guillaumetissier\QrCode\Generator\Encoder\Encoder;
use RuntimeException;

/**
 * Builds QR code matrices and renders them as GD images, for the tests of the image decoding.
 */
final class QrImageFactory
{
    public static function matrix(
        string $text,
        ErrorCorrectionLevel $errorCorrectionLevel = ErrorCorrectionLevel::LOW
    ): BitMatrix {
        $encoder = Encoder::create()->withErrorCorrectionLevel($errorCorrectionLevel)->withData($text);
        $data = $encoder->encode();

        return BitMatrixBuilder::create()
            ->withErrorCorrectionLevel($errorCorrectionLevel)
            ->withVersion($encoder->version())
            ->withData($data)
            ->build();
    }

    public static function render(
        BitMatrix $matrix,
        int $scale = 4,
        int $margin = 4,
        int $foreground = 0x000000,
        int $background = 0xFFFFFF
    ): GdImage {
        $size = $matrix->size();
        $side = ($size + 2 * $margin) * $scale;
        $image = imagecreatetruecolor($side, $side);
        if ($image === false) {
            throw new RuntimeException('Cannot create the image');
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefilledrectangle($image, 0, 0, $side - 1, $side - 1, $background);
        foreach ($matrix->toArray() as $row => $values) {
            foreach ($values as $col => $value) {
                if ($value === 1) {
                    $x = ($col + $margin) * $scale;
                    $y = ($row + $margin) * $scale;
                    imagefilledrectangle($image, $x, $y, $x + $scale - 1, $y + $scale - 1, $foreground);
                }
            }
        }

        return $image;
    }

    public static function binarize(GdImage $image): BinaryImage
    {
        return Binarizer::create()->binarize(ImageReader::create()->read($image));
    }
}
