<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\Mask;
use Guillaumetissier\QrCode\Enums\Version;

/**
 * Result of the decoding of a QR code.
 */
final class DecodedQrCode
{
    public function __construct(
        private readonly string $text,
        private readonly Version $version,
        private readonly ErrorCorrectionLevel $errorCorrectionLevel,
        private readonly Mask $mask,
        private readonly int $numCorrectedCodewords
    ) {
    }

    /**
     * @return string the decoded text, in UTF-8
     */
    public function text(): string
    {
        return $this->text;
    }

    public function version(): Version
    {
        return $this->version;
    }

    public function errorCorrectionLevel(): ErrorCorrectionLevel
    {
        return $this->errorCorrectionLevel;
    }

    public function mask(): Mask
    {
        return $this->mask;
    }

    /**
     * @return int number of codewords the error correction had to correct
     */
    public function numCorrectedCodewords(): int
    {
        return $this->numCorrectedCodewords;
    }

    public function __toString(): string
    {
        return $this->text;
    }
}
