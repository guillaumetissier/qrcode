<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Decoder\BitMatrixReader\BitMatrixReader;
use Guillaumetissier\QrCode\Decoder\BitMatrixReaderInterface;
use Guillaumetissier\QrCode\Decoder\Decoder\Decoder;
use Guillaumetissier\QrCode\Decoder\DecodedQrCode;
use Guillaumetissier\QrCode\Decoder\DecoderInterface;
use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;
use Guillaumetissier\QrCode\Logger\LevelFilteredLogger;
use Psr\Log\LoggerInterface;

/**
 * Decodes a QR code. For now, from the matrix of its modules (dark = 1); decoding from an image comes next.
 */
final class QrCodeDecoder
{
    private ?BitMatrix $bitMatrix = null;

    public static function create(?LoggerInterface $logger = null, ?string $logLevel = null): self
    {
        $levelFilteredLogger = new LevelFilteredLogger($logger);
        if ($logLevel) {
            $levelFilteredLogger->setLogLevel($logLevel);
        }

        return new self(
            BitMatrixReader::create($levelFilteredLogger),
            Decoder::create($levelFilteredLogger),
            $levelFilteredLogger
        );
    }

    private function __construct(
        private readonly BitMatrixReaderInterface $bitMatrixReader,
        private readonly DecoderInterface $decoder,
        private readonly ?IOLoggerInterface $logger = null,
    ) {
    }

    private function __clone()
    {
    }

    public function withBitMatrix(BitMatrix $bitMatrix): self
    {
        $this->bitMatrix = $bitMatrix;

        return $this;
    }

    /**
     * @throws MissingInfoException
     * @throws DecodingException
     */
    public function decode(): DecodedQrCode
    {
        if ($this->bitMatrix === null) {
            throw MissingInfoException::missingInfo('bitMatrix', self::class);
        }

        $this->logger?->notice('###### Reading QR code matrix ######', ['class' => self::class]);
        $symbolCodewords = $this->bitMatrixReader->read($this->bitMatrix);

        $this->logger?->notice('###### Decoding codewords ######', ['class' => self::class]);
        $decoded = $this->decoder->decode($symbolCodewords);

        $this->logger?->notice('###### QR code was decoded ######', ['class' => self::class]);

        return $decoded;
    }
}
