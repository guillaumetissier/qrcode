<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Exception;

final class DecodingException extends \Exception
{
    public static function invalidSize(int $size): self
    {
        return new self(
            "A QR code is a square of 21×21 to 177×177 modules, by steps of 4 modules: {$size}×{$size} given."
        );
    }

    public static function unreadableFormatInfo(): self
    {
        return new self('The format information cannot be read: both copies hold more than 3 errors.');
    }

    public static function versionMismatch(int $version, int $size): self
    {
        return new self(
            "The version information says version $version, which does not match a symbol of $size modules."
        );
    }

    public static function uncorrectableBlock(int $block): self
    {
        return new self("The block $block holds too many errors to be corrected.");
    }

    public static function truncatedData(): self
    {
        return new self('The data end before the announced number of characters.');
    }

    public static function unsupportedMode(string $modeIndicator): self
    {
        return new self("The mode $modeIndicator (Kanji, structured append, FNC1…) is not supported yet.");
    }

    public static function invalidMode(string $modeIndicator): self
    {
        return new self("$modeIndicator is not a valid mode indicator.");
    }

    public static function invalidCharacter(string $mode, int $value): self
    {
        return new self("The value $value is not valid in $mode mode.");
    }

    public static function invalidEciDesignator(): self
    {
        return new self('The ECI designator is not valid.');
    }

    public static function unsupportedEci(int $eci): self
    {
        return new self("The ECI $eci is not supported: only ISO/IEC 8859-1 (1, 3), US-ASCII (27) and UTF-8 (26) are.");
    }

    private function __construct(string $message)
    {
        parent::__construct($message, ExceptionCode::DECODING_FAILED->value);
    }
}
