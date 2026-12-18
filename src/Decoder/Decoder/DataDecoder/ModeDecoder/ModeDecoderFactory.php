<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder\ModeDecoder;

use Guillaumetissier\QrCode\Decoder\Decoder\ModeDecoderFactoryInterface;
use Guillaumetissier\QrCode\Enums\Mode;

final class ModeDecoderFactory implements ModeDecoderFactoryInterface
{
    public static function create(): self
    {
        return new self();
    }

    private function __construct()
    {
    }

    private function __clone()
    {
    }

    public function createModeDecoder(Mode $mode): ModeDecoderInterface
    {
        return match ($mode) {
            Mode::NUMERIC => new NumericDecoder(),
            Mode::ALPHANUMERIC => new AlphanumericDecoder(),
            Mode::BYTE => new ByteDecoder(),
        };
    }
}
