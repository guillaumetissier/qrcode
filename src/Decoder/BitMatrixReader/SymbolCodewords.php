<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\BitMatrixReader;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\Mask;
use Guillaumetissier\QrCode\Enums\Version;

/**
 * What the reading of a symbol gives: its version, error correction level and mask, and its codewords
 * as they are placed in the symbol (blocks interleaved, before error correction).
 */
final class SymbolCodewords
{
    /**
     * @param list<int> $codewords
     */
    public function __construct(
        private readonly Version $version,
        private readonly ErrorCorrectionLevel $errorCorrectionLevel,
        private readonly Mask $mask,
        private readonly array $codewords
    ) {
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
     * @return list<int>
     */
    public function codewords(): array
    {
        return $this->codewords;
    }
}
