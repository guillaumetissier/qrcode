<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\BitString;

use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\QrCode\Common\DataDependentTrait;
use Guillaumetissier\QrCode\Common\ModeDependentTrait;
use Guillaumetissier\QrCode\Common\VersionDependentTrait;
use Guillaumetissier\QrCode\Enums\Mode;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;

final class CharCountIndicator implements CharCountIndicatorInterface
{
    use VersionDependentTrait;
    use ModeDependentTrait;
    use DataDependentTrait;

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self($logger);
    }

    private function __construct(private readonly ?IOLoggerInterface $logger = null)
    {
    }

    private function __clone()
    {
    }

    /**
     * ISO/IEC 18004:2015 §7.4.1, Table 3: number of bits of the character count indicator.
     */
    public static function bitLength(Mode $mode, Version $version): int
    {
        $versionRange = match (true) {
            $version->value <= 9 => 0,
            $version->value <= 26 => 1,
            default => 2,
        };

        $bitLengths = match ($mode) {
            Mode::NUMERIC => [10, 12, 14],
            Mode::ALPHANUMERIC => [9, 11, 13],
            Mode::BYTE => [8, 16, 16],
        };

        return $bitLengths[$versionRange];
    }

    /**
     * @throws MissingInfoException
     */
    public function bitString(): BitStringInterface
    {
        $mode = $this->mode();
        $version = $this->version();
        $data = $this->data();

        $this->logger?->input(
            [
                'Mode' => $mode,
                'Version' => $version,
                'data size' => strlen($data),
            ],
            [
                'class' => self::class,
            ]
        );

        $biCount = self::bitLength($mode, $version);

        $cci = BitStringImmutable::fromString(str_pad(decbin(strlen($data)), $biCount, '0', STR_PAD_LEFT));

        $this->logger?->output("Cci = $cci", ['class' => self::class]);

        return $cci;
    }
}
