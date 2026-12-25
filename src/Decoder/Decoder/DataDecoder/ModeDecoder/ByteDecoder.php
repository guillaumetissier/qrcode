<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder\ModeDecoder;

use Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder\BitReader;

/**
 * ISO/IEC 18004:2015 §7.4.6: one byte on 8 bits. The bytes are returned as they are: their character set depends on
 * the ECI in force.
 */
final class ByteDecoder implements ModeDecoderInterface
{
    private const BITS_PER_BYTE = 8;

    public function decode(BitReader $reader, int $count): string
    {
        $bytes = '';
        for ($i = 0; $i < $count; $i++) {
            $bytes .= chr($reader->readInt(self::BITS_PER_BYTE) & 0xFF);
        }

        return $bytes;
    }
}
