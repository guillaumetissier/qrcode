<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\ImageReader;

use GdImage;
use Generator;
use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;

/**
 * Reads an image with GD and converts it to grayscale. Transparent pixels are composed on a white background.
 *
 * @internal
 */
final class ImageReader
{
    private const MAX_ALPHA = 127;
    private const WHITE = 255;

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self($logger);
    }

    private function __construct(private readonly ?IOLoggerInterface $logger = null)
    {
    }

    private function __clone()
    {
    }

    /**
     * @param string|GdImage $image path of a PNG, JPEG, GIF, WebP or BMP file, or a GD image
     * @throws DecodingException
     */
    public function read(string|GdImage $image): LuminanceImage
    {
        return $this->luminanceImage($this->trueColorImage($image));
    }

    /**
     * Reading a large image, and finding a symbol in it, take time: an image larger than $maxSide pixels is first
     * read reduced to that size, which is enough for most symbols, then at its full size, for a small symbol in it.
     *
     * @param string|GdImage $image path of a PNG, JPEG, GIF, WebP or BMP file, or a GD image
     * @return Generator<LuminanceImage> the image reduced if it is larger than $maxSide, then at its full size
     * @throws DecodingException
     */
    public function readAtScales(string|GdImage $image, int $maxSide): Generator
    {
        $gdImage = $this->trueColorImage($image);
        $width = imagesx($gdImage);
        $height = imagesy($gdImage);
        $scale = $maxSide / max($width, $height);
        if ($scale < 1) {
            $reducedWidth = max(1, (int) round($width * $scale));
            $reducedHeight = max(1, (int) round($height * $scale));
            $reduced = imagecreatetruecolor($reducedWidth, $reducedHeight);
            imagealphablending($reduced, false);
            imagesavealpha($reduced, true);
            // resampling averages the pixels covered by each pixel of the reduced image: thin modules are kept
            imagecopyresampled($reduced, $gdImage, 0, 0, 0, 0, $reducedWidth, $reducedHeight, $width, $height);
            yield $this->luminanceImage($reduced);
        }
        yield $this->luminanceImage($gdImage);
    }

    /**
     * @throws DecodingException
     */
    private function trueColorImage(string|GdImage $image): GdImage
    {
        $gdImage = $image instanceof GdImage ? $image : $this->load($image);

        return imageistruecolor($gdImage) ? $gdImage : $this->toTrueColor($gdImage);
    }

    private function luminanceImage(GdImage $gdImage): LuminanceImage
    {
        $width = imagesx($gdImage);
        $height = imagesy($gdImage);
        $bytes = '';
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $bytes .= chr($this->luminance((int) imagecolorat($gdImage, $x, $y)) & 0xFF);
            }
        }
        $this->logger?->output("Image of {$width}×{$height} pixels", ['class' => self::class]);

        return new LuminanceImage($width, $height, $bytes);
    }

    /**
     * @throws DecodingException
     */
    private function load(string $path): GdImage
    {
        if (str_contains($path, "\0") || !is_file($path)) {
            throw DecodingException::imageNotFound($path);
        }
        $content = file_get_contents($path);
        $gdImage = is_string($content) && $content !== '' ? @imagecreatefromstring($content) : false;
        if ($gdImage === false) {
            throw DecodingException::unreadableImage($path);
        }

        return $gdImage;
    }

    /**
     * Palette image (GIF, PNG-8): copied, so that the image given by the caller is not modified, on a white
     * background.
     */
    private function toTrueColor(GdImage $paletteImage): GdImage
    {
        $width = imagesx($paletteImage);
        $height = imagesy($paletteImage);
        $trueColorImage = imagecreatetruecolor($width, $height);
        // imagecopy() skips the transparent color of a palette image: those pixels keep this white background
        imagefill($trueColorImage, 0, 0, 0xFFFFFF);
        imagecopy($trueColorImage, $paletteImage, 0, 0, 0, 0, $width, $height);

        return $trueColorImage;
    }

    /**
     * ITU-R BT.601 luma of a true color pixel (0x7FRRGGBB, alpha from 0 opaque to 127 transparent).
     */
    private function luminance(int $color): int
    {
        $alpha = ($color >> 24) & 0x7F;
        $red = ($color >> 16) & 0xFF;
        $green = ($color >> 8) & 0xFF;
        $blue = $color & 0xFF;
        $luminance = intdiv(299 * $red + 587 * $green + 114 * $blue, 1000);

        return intdiv($luminance * (self::MAX_ALPHA - $alpha) + self::WHITE * $alpha, self::MAX_ALPHA);
    }
}
