<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixBuilder\BitMatrixMasker;

use Generator;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\BitMatrixMasker\PenaltyScoreCalculator\{
    PenaltyScoreCalculatorInterface,
};

interface PenaltyScoreCalculatorGeneratorInterface
{
    /**
     * @return Generator<PenaltyScoreCalculatorInterface>
     */
    public function generatePenaltyScoreCalculators(): Generator;
}
