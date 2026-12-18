<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder;

use Guillaumetissier\QrCode\Exception\DecodingException;

/**
 * Reads a bit stream, from the most significant bit.
 */
final class BitReader
{
    private int $offset = 0;

    public function __construct(private readonly string $bits)
    {
    }

    public function remaining(): int
    {
        return strlen($this->bits) - $this->offset;
    }

    /**
     * @throws DecodingException if fewer than $numBits bits are left
     */
    public function readBits(int $numBits): string
    {
        if ($numBits > $this->remaining()) {
            throw DecodingException::truncatedData();
        }
        $bits = substr($this->bits, $this->offset, $numBits);
        $this->offset += $numBits;

        return $bits;
    }

    /**
     * @throws DecodingException if fewer than $numBits bits are left
     */
    public function readInt(int $numBits): int
    {
        return (int) bindec($this->readBits($numBits));
    }
}
