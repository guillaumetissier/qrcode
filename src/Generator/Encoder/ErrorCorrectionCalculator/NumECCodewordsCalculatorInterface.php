<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\Encoder\ErrorCorrectionCalculator;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\Version;

interface NumECCodewordsCalculatorInterface
{
    public function setErrorCorrectionLevel(ErrorCorrectionLevel $errorCorrectionLevel): self;

    public function setVersion(Version $version): self;

    public function calculate(): int;
}
