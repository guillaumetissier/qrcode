<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixBuilder\BitMatrixMasker\PenaltyScoreCalculator;

use Guillaumetissier\QrCode\Common\BitMatrix;

interface PenaltyScoreCalculatorInterface
{
    public function calculateScore(BitMatrix $matrix): int;
}
