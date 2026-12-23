<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode;

use GdImage;
use Generator;
use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Decoder\BitMatrixReader\BitMatrixReader;
use Guillaumetissier\QrCode\Decoder\BitMatrixReaderInterface;
use Guillaumetissier\QrCode\Decoder\Decoder\Decoder;
use Guillaumetissier\QrCode\Decoder\DecodedQrCode;
use Guillaumetissier\QrCode\Decoder\DecoderInterface;
use Guillaumetissier\QrCode\Decoder\ImageReader\BinaryImage;
use Guillaumetissier\QrCode\Decoder\ImageReader\Binarizer;
use Guillaumetissier\QrCode\Decoder\ImageReader\ImageReader;
use Guillaumetissier\QrCode\Decoder\SymbolDetector\SymbolDetector;
use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;
use Guillaumetissier\QrCode\Logger\LevelFilteredLogger;
use Psr\Log\LoggerInterface;

/**
 * Decodes a QR code, from an image or from the matrix of its modules (dark = 1).
 */
final class QrCodeDecoder
{
    /** Module grids found in a black and white image that are decoded at most, until one of them is a valid symbol */
    private const MAX_ATTEMPTS = 30;
    /** Larger images are first read reduced to this size, in pixels */
    private const MAX_SIDE = 1600;

    private ?BitMatrix $bitMatrix = null;

    private string|GdImage|null $image = null;

    public static function create(?LoggerInterface $logger = null, ?string $logLevel = null): self
    {
        $levelFilteredLogger = new LevelFilteredLogger($logger);
        if ($logLevel) {
            $levelFilteredLogger->setLogLevel($logLevel);
        }

        return new self(
            ImageReader::create($levelFilteredLogger),
            Binarizer::create($levelFilteredLogger),
            SymbolDetector::create($levelFilteredLogger),
            BitMatrixReader::create($levelFilteredLogger),
            Decoder::create($levelFilteredLogger),
            $levelFilteredLogger
        );
    }

    private function __construct(
        private readonly ImageReader $imageReader,
        private readonly Binarizer $binarizer,
        private readonly SymbolDetector $symbolDetector,
        private readonly BitMatrixReaderInterface $bitMatrixReader,
        private readonly DecoderInterface $decoder,
        private readonly ?IOLoggerInterface $logger = null,
    ) {
    }

    private function __clone()
    {
    }

    /**
     * @param string|GdImage $image path of a PNG, JPEG, GIF, WebP or BMP file, or a GD image
     */
    public function withImage(string|GdImage $image): self
    {
        $this->image = $image;
        $this->bitMatrix = null;

        return $this;
    }

    public function withBitMatrix(BitMatrix $bitMatrix): self
    {
        $this->bitMatrix = $bitMatrix;
        $this->image = null;

        return $this;
    }

    /**
     * @throws MissingInfoException
     * @throws DecodingException
     */
    public function decode(): DecodedQrCode
    {
        if ($this->bitMatrix !== null) {
            return $this->decodeBitMatrix($this->bitMatrix);
        }
        if ($this->image === null) {
            throw MissingInfoException::missingInfo('image or bitMatrix', self::class);
        }

        return $this->decodeImage($this->image);
    }

    /**
     * @throws DecodingException
     */
    private function decodeBitMatrix(BitMatrix $bitMatrix): DecodedQrCode
    {
        $this->logger?->notice('###### Reading QR code matrix ######', ['class' => self::class]);
        $symbolCodewords = $this->bitMatrixReader->read($bitMatrix);

        $this->logger?->notice('###### Decoding codewords ######', ['class' => self::class]);
        $decoded = $this->decoder->decode($symbolCodewords);

        $this->logger?->notice('###### QR code was decoded ######', ['class' => self::class]);

        return $decoded;
    }

    /**
     * Decodes the module grids found in the image, most likely first, until one of them is a valid symbol.
     *
     * @throws DecodingException the error of the most likely grid, if none is valid
     */
    private function decodeImage(string|GdImage $image): DecodedQrCode
    {
        $firstError = null;
        foreach ($this->binaryImages($image) as [$binaryImage, $lightOnDark]) {
            $this->logger?->notice('###### Detecting QR code ######', ['class' => self::class]);
            $attempt = 0;
            foreach ($this->symbolDetector->candidates($binaryImage, $lightOnDark) as $bitMatrix) {
                try {
                    return $this->decodeBitMatrix($bitMatrix);
                } catch (DecodingException $exception) {
                    $attempt++;
                    $this->logger?->info(
                        "Attempt $attempt failed: {$exception->getMessage()}",
                        ['class' => self::class]
                    );
                    $firstError ??= $exception;
                    if ($attempt >= self::MAX_ATTEMPTS) {
                        break;
                    }
                }
            }
        }

        throw $firstError ?? DecodingException::symbolNotFound();
    }

    /**
     * A large image is first read reduced, then at its full size. The global threshold comes first: it is faster, and
     * exact on clean images. The local thresholds follow, for photos.
     *
     * @return Generator<array{BinaryImage, bool}> the black and white images, and whether to try them with their colors
     *     swapped (light symbols on a dark background are rare: not in the full size of a reduced image)
     * @throws DecodingException if the image cannot be read
     */
    private function binaryImages(string|GdImage $image): Generator
    {
        $this->logger?->notice('###### Reading image ######', ['class' => self::class]);
        foreach ($this->imageReader->readAtScales($image, self::MAX_SIDE) as $scale => $luminanceImage) {
            // a large image read at its full size, after it was read reduced, is a photo with a small symbol
            if ($scale === 0) {
                yield [$this->binarizer->binarize($luminanceImage), true];
            }
            yield [$this->binarizer->binarizeLocally($luminanceImage), $scale === 0];
        }
    }
}
