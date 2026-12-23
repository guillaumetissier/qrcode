<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Support;

use GdImage;
use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Decoder\ImageReader\BinaryImage;
use Guillaumetissier\QrCode\Decoder\ImageReader\Binarizer;
use Guillaumetissier\QrCode\Decoder\ImageReader\ImageReader;
use Guillaumetissier\QrCode\Decoder\SymbolDetector\PerspectiveTransform;
use Guillaumetissier\QrCode\Decoder\SymbolDetector\Point;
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
        $encoder = Encoder::create()->setErrorCorrectionLevel($errorCorrectionLevel)->setData($text);
        $data = $encoder->encode();

        return BitMatrixBuilder::create()
            ->setErrorCorrectionLevel($errorCorrectionLevel)
            ->setVersion($encoder->version())
            ->setData($data)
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
        $image = imagecreatetruecolor(max(1, $side), max(1, $side));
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

    /**
     * Renders a matrix as a photo of a printed symbol: seen in perspective, with uneven lighting, blur, noise and
     * JPEG compression. The corners of the symbol, quiet zone included, are mapped to $corners (top left, top right,
     * bottom right, bottom left, as the symbol is read); the rest of the image is a grey background.
     *
     * @param array{Point, Point, Point, Point} $corners
     * @param float $darkest lighting at the right of the image, from 0 (black) to 1 (as bright as at the left)
     * @param float $shadow lighting in a shadow that covers the bottom right half of the image, from 0 to 1 (none)
     */
    public static function photo(
        BitMatrix $matrix,
        array $corners,
        int $width,
        int $height,
        int $margin = 4,
        float $darkest = 1.0,
        float $shadow = 1.0,
        int $blur = 0,
        int $noise = 0,
        ?int $jpegQuality = null,
        int $seed = 1
    ): GdImage {
        $values = $matrix->toArray();
        $side = (float) ($matrix->size() + 2 * $margin);
        $square = [new Point(0.0, 0.0), new Point($side, 0.0), new Point($side, $side), new Point(0.0, $side)];
        $toModules = PerspectiveTransform::fromQuadrilaterals($corners, $square);

        $image = imagecreatetruecolor(max(1, $width), max(1, $height));
        if ($image === false) {
            throw new RuntimeException('Cannot create the image');
        }
        mt_srand($seed);
        $subPixels = [[0.25, 0.25], [0.75, 0.25], [0.25, 0.75], [0.75, 0.75]];
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                // background (grey), ink (black) or paper (white), averaged over 4 points of the pixel
                $sum = 0;
                foreach ($subPixels as [$dx, $dy]) {
                    $module = $toModules->transform(new Point($x + $dx, $y + $dy));
                    $outside = $module->x() < 0 || $module->y() < 0 || $module->x() >= $side || $module->y() >= $side;
                    $dark = ($values[$module->pixelY() - $margin][$module->pixelX() - $margin] ?? 0) === 1;
                    $sum += $outside ? 140 : ($dark ? 20 : 235);
                }
                $lighting = 1.0 - (1.0 - $darkest) * $x / max(1, $width - 1);
                // the edge of the shadow is a diagonal of the image, blurred over 6 pixels
                $inShadow = max(0.0, min(1.0, (($x - $width / 2) + ($y - $height / 2)) / 6 + 0.5));
                $lighting *= 1.0 - (1.0 - $shadow) * $inShadow;
                $gray = (int) round($sum / 4 * $lighting) + ($noise > 0 ? mt_rand(-$noise, $noise) : 0);
                $gray = max(0, min(255, $gray));
                imagesetpixel($image, $x, $y, ($gray << 16) | ($gray << 8) | $gray);
            }
        }
        for ($i = 0; $i < $blur; $i++) {
            imagefilter($image, IMG_FILTER_GAUSSIAN_BLUR);
        }
        if ($jpegQuality !== null) {
            ob_start();
            imagejpeg($image, null, $jpegQuality);
            $compressed = imagecreatefromstring((string) ob_get_clean());
            if ($compressed === false) {
                throw new RuntimeException('Cannot compress the image');
            }
            $image = $compressed;
        }

        return $image;
    }

    /**
     * Corners, for photo(), of a symbol centred in an image: its top edge is shrunk (perspective), then it is rotated.
     *
     * @param float $pixelsPerModule module size at the bottom edge of the symbol, before rotation
     * @param float $top length of the top edge, as a fraction of the bottom edge
     * @param float $angle clockwise rotation, in degrees
     * @return array{Point, Point, Point, Point} top left, top right, bottom right, bottom left
     */
    public static function corners(
        BitMatrix $matrix,
        int $width,
        int $height,
        float $pixelsPerModule,
        float $top = 1.0,
        float $angle = 0.0,
        int $margin = 4
    ): array {
        $half = ($matrix->size() + 2 * $margin) * $pixelsPerModule / 2;
        $cos = cos(deg2rad($angle));
        $sin = sin(deg2rad($angle));
        $place = fn(float $x, float $y): Point => new Point(
            $width / 2 + $x * $cos - $y * $sin,
            $height / 2 + $x * $sin + $y * $cos
        );

        return [
            $place(-$half * $top, -$half),
            $place($half * $top, -$half),
            $place($half, $half),
            $place(-$half, $half),
        ];
    }

    public static function binarize(GdImage $image): BinaryImage
    {
        return Binarizer::create()->binarize(ImageReader::create()->read($image));
    }
}
