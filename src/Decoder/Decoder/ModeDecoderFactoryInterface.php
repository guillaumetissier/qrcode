<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder;

use Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder\ModeDecoder\ModeDecoderInterface;
use Guillaumetissier\QrCode\Enums\Mode;

interface ModeDecoderFactoryInterface
{
    public function createModeDecoder(Mode $mode): ModeDecoderInterface;
}
