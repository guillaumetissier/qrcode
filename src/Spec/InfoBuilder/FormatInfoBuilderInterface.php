<?php

namespace Guillaumetissier\QrCode\Spec\InfoBuilder;

use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\Mask;

interface FormatInfoBuilderInterface
{
    public function setMask(Mask $mask): self;

    public function setErrorCorrectionLevel(ErrorCorrectionLevel $ecl): self;

    public function build(): BitStringInterface;
}
