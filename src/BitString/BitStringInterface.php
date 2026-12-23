<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\BitString;

use Guillaumetissier\BitString\BitStringInterface as BaseBitStringInterface;

interface BitStringInterface
{
    public function bitString(): BaseBitStringInterface;
}
