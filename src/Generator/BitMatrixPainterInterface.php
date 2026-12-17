<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Generator\Commands\Output\OutputOptionsInterface;

interface BitMatrixPainterInterface
{
    public function withOutputOptions(OutputOptionsInterface $outputOptions): self;

    public function paint(BitMatrix $matrix): void;
}
