<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode;

use GdImage;
use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Decoder\BitMatrixReader\BitMatrixReader;
use Guillaumetissier\QrCode\Decoder\BitMatrixReaderInterface;
use Guillaumetissier\QrCode\Decoder\Decoder\Decoder;
use Guillaumetissier\QrCode\Decoder\DecodedQrCode;
use Guillaumetissier\QrCode\Decoder\DecoderInterface;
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
        $bitMatrix = $this->bitMatrix ?? ($this->image !== null ? $this->readImage($this->image) : null);
        if ($bitMatrix === null) {
            throw MissingInfoException::missingInfo('image or bitMatrix', self::class);
        }

        $this->logger?->notice('###### Reading QR code matrix ######', ['class' => self::class]);
        $symbolCodewords = $this->bitMatrixReader->read($bitMatrix);

        $this->logger?->notice('###### Decoding codewords ######', ['class' => self::class]);
        $decoded = $this->decoder->decode($symbolCodewords);

        $this->logger?->notice('###### QR code was decoded ######', ['class' => self::class]);

        return $decoded;
    }

    /**
     * @throws DecodingException
     */
    private function readImage(string|GdImage $image): BitMatrix
    {
        $this->logger?->notice('###### Reading image ######', ['class' => self::class]);
        $binaryImage = $this->binarizer->binarize($this->imageReader->read($image));

        $this->logger?->notice('###### Detecting QR code ######', ['class' => self::class]);

        return $this->symbolDetector->detect($binaryImage);
    }
}
