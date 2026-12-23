<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\BitString;

use Guillaumetissier\QrCode\Enums\Mask;

interface MaskReferenceInterface extends BitStringInterface
{
    public function setMask(Mask $mask): self;
}
