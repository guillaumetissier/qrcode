<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\Encoder\DataEncoder;

use Guillaumetissier\QrCode\Generator\Encoder\DataEncoder\ModeEncoder\ModeEncoderInterface;
use Guillaumetissier\QrCode\Enums\Mode;

interface ModeEncoderFactoryInterface
{
    public function getModeEncoder(Mode $mode): ModeEncoderInterface;
}
