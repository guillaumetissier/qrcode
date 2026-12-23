<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator;

use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\Version;

interface BitMatrixBuilderInterface
{
    public function setErrorCorrectionLevel(ErrorCorrectionLevel $errorCorrectionLevel): self;

    public function setVersion(Version $version): self;

    public function setData(BitStringInterface $data): self;

    public function build(): BitMatrix;
}
