<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\Encoder;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\Mode;
use Guillaumetissier\QrCode\Enums\Version;

interface DataEncoderInterface
{
    public function setData(string $data): self;

    public function setMode(Mode $mode): self;

    public function setVersion(Version $version): self;

    public function setErrorCorrectionLevel(ErrorCorrectionLevel $errorCorrectionLevel): self;

    public function encode(): BitString;
}
