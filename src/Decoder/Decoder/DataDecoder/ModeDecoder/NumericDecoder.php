<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder\ModeDecoder;

use Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder\BitReader;
use Guillaumetissier\QrCode\Exception\DecodingException;

/**
 * ISO/IEC 18004:2015 §7.4.4: groups of 3 digits on 10 bits, the last group of 2 digits on 7 bits or of 1 digit
 * on 4 bits.
 */
final class NumericDecoder implements ModeDecoderInterface
{
    private const BITS_PER_GROUP = [1 => 4, 2 => 7, 3 => 10];

    public function decode(BitReader $reader, int $count): string
    {
        $digits = '';
        for ($left = $count; $left > 0; $left -= 3) {
            $numDigits = min(3, $left);
            $value = $reader->readInt(self::BITS_PER_GROUP[$numDigits]);
            if ($value >= 10 ** $numDigits) {
                throw DecodingException::invalidCharacter('numeric', $value);
            }
            $digits .= str_pad((string) $value, $numDigits, '0', STR_PAD_LEFT);
        }

        return $digits;
    }
}
