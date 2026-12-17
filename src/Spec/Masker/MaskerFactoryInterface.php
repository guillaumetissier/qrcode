<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec\Masker;

use Guillaumetissier\QrCode\Spec\Masker\MaskerInterface;
use Guillaumetissier\QrCode\Enums\Mask;

interface MaskerFactoryInterface
{
    public function createMasker(Mask $mask): MaskerInterface;
}
