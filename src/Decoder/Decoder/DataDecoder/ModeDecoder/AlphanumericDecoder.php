<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder\ModeDecoder;

use Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder\BitReader;
use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\QrCode\Spec\AlphanumericCharset;

/**
 * ISO/IEC 18004:2015 §7.4.5: pairs of characters on 11 bits (45 × first + second), the last single character
 * on 6 bits.
 */
final class AlphanumericDecoder implements ModeDecoderInterface
{
    private const BITS_PER_PAIR = 11;
    private const BITS_PER_CHARACTER = 6;

    public function decode(BitReader $reader, int $count): string
    {
        $characters = '';
        for ($left = $count; $left > 0; $left -= 2) {
            if ($left >= 2) {
                $value = $reader->readInt(self::BITS_PER_PAIR);
                $characters .= $this->character(intdiv($value, AlphanumericCharset::size()), $value)
                    . $this->character($value % AlphanumericCharset::size(), $value);
            } else {
                $value = $reader->readInt(self::BITS_PER_CHARACTER);
                $characters .= $this->character($value, $value);
            }
        }

        return $characters;
    }

    /**
     * @throws DecodingException
     */
    private function character(int $value, int $readValue): string
    {
        return AlphanumericCharset::characterOf($value)
            ?? throw DecodingException::invalidCharacter('alphanumeric', $readValue);
    }
}
