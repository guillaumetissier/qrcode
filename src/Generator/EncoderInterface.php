<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator;

use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\Mode;
use Guillaumetissier\QrCode\Enums\Version;

interface EncoderInterface
{
    public function setData(string $data): self;

    public function setErrorCorrectionLevel(ErrorCorrectionLevel $errorCorrectionLevel): self;

    public function version(): Version;

    public function encode(): BitStringInterface;
}
