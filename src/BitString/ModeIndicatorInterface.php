<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\BitString;

use Guillaumetissier\QrCode\Enums\Mode;

interface ModeIndicatorInterface extends BitStringAwareInterface
{
    public function setMode(Mode $mode): self;
}
