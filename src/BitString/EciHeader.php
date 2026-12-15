<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\BitString;

use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\QrCode\Enums\Mode;

/**
 * ECI header declaring UTF-8 (ECI assignment number 26), ISO/IEC 18004:2015 §7.4.2 and §7.4.3.2:
 * ECI mode indicator 0111 followed by the 8-bit ECI designator 00011010.
 *
 * Without ECI, byte mode data is read as ISO/IEC 8859-1. Data are UTF-8 strings, so the header is needed
 * in byte mode as soon as the data contain a non-ASCII character. ASCII data are the same in UTF-8 and
 * in ISO/IEC 8859-1 and get no header.
 */
final class EciHeader
{
    private const UTF8_ECI_HEADER = '0111' . '00011010';

    public static function create(): self
    {
        return new self();
    }

    private function __construct()
    {
    }

    public function isRequired(Mode $mode, string $data): bool
    {
        return $mode === Mode::BYTE && preg_match('/[\x80-\xFF]/', $data) === 1;
    }

    public function bitString(): BitStringInterface
    {
        return BitStringImmutable::fromString(self::UTF8_ECI_HEADER);
    }
}
