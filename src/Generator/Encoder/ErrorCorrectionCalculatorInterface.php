<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\Encoder;

use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\QrCode\Generator\Encoder\DataSplitter\DataBlockInterface;

interface ErrorCorrectionCalculatorInterface
{
    public function calculateErrorCorrection(DataBlockInterface $dataBlock): BitStringInterface;
}
