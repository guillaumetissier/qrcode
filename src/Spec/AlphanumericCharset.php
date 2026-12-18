<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec;

/**
 * ISO/IEC 18004:2015 §7.4.5, Table 5: the 45 characters of the alphanumeric mode and their values.
 */
final class AlphanumericCharset
{
    public const CHARACTERS = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:';

    public static function size(): int
    {
        return strlen(self::CHARACTERS);
    }

    /**
     * @return int|null null if the character is not in the charset
     */
    public static function valueOf(string $character): ?int
    {
        $value = strlen($character) === 1 ? strpos(self::CHARACTERS, $character) : false;

        return $value === false ? null : $value;
    }

    /**
     * @return string|null null if the value is not in 0..44
     */
    public static function characterOf(int $value): ?string
    {
        return $value >= 0 && $value < self::size() ? self::CHARACTERS[$value] : null;
    }
}
