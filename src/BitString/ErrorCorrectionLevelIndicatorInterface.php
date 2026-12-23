<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\BitString;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

interface ErrorCorrectionLevelIndicatorInterface extends BitStringInterface
{
    public function setErrorCorrectionLevel(ErrorCorrectionLevel $errorCorrectionLevel): self;
}
