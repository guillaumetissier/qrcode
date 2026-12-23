<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\BitString;

use Guillaumetissier\BitString\BitStringInterface;

interface BitStringAwareInterface
{
    public function bitString(): BitStringInterface;
}
