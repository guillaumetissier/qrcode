<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder;

use Guillaumetissier\QrCode\Exception\DecodingException;

/**
 * Converts the bytes of byte mode segments to UTF-8, according to the ECI in force (ISO/IEC 18004:2015 §7.4.2).
 *
 * Without ECI, byte mode data are ISO/IEC 8859-1 according to the standard, but many encoders write UTF-8 without
 * saying so: bytes that form valid UTF-8 are therefore kept as UTF-8, the others are read as ISO/IEC 8859-1.
 */
final class ByteCharset
{
    private const ECI_ISO_8859_1 = [1, 3];
    private const ECI_UTF_8 = 26;
    private const ECI_US_ASCII = 27;

    /**
     * @param int|null $eci the ECI in force, null if none
     * @throws DecodingException if the ECI is not supported
     */
    public static function toUtf8(string $bytes, ?int $eci): string
    {
        if ($bytes === '') {
            return '';
        }

        return match (true) {
            $eci === null => preg_match('//u', $bytes) === 1 ? $bytes : self::latin1ToUtf8($bytes),
            in_array($eci, self::ECI_ISO_8859_1, true) => self::latin1ToUtf8($bytes),
            $eci === self::ECI_UTF_8, $eci === self::ECI_US_ASCII => $bytes,
            default => throw DecodingException::unsupportedEci($eci),
        };
    }

    /**
     * ISO/IEC 8859-1 characters are the Unicode code points U+0000 to U+00FF.
     */
    private static function latin1ToUtf8(string $bytes): string
    {
        $utf8 = '';
        foreach (str_split($bytes) as $byte) {
            $code = ord($byte);
            $utf8 .= $code < 0x80 ? $byte : chr(0xC0 | ($code >> 6)) . chr(0x80 | ($code & 0x3F));
        }

        return $utf8;
    }
}
