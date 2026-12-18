<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder\Deinterleaver;

/**
 * A block of codewords: its data codewords followed by its error correction codewords.
 */
final class CodewordBlock
{
    /**
     * @param list<int> $codewords
     */
    public function __construct(private readonly array $codewords, private readonly int $numErrorCorrectionCodewords)
    {
    }

    /**
     * @return list<int>
     */
    public function codewords(): array
    {
        return $this->codewords;
    }

    public function numErrorCorrectionCodewords(): int
    {
        return $this->numErrorCorrectionCodewords;
    }
}
