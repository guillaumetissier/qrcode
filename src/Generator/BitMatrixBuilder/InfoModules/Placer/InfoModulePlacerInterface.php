<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixBuilder\InfoModules\Placer;

use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\QrCode\Common\BitMatrix;

interface InfoModulePlacerInterface
{
    public function withData(BitStringInterface $data): self;

    public function place(BitMatrix $matrix): void;
}
