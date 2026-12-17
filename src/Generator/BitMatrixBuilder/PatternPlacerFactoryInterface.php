<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixBuilder;

use Guillaumetissier\QrCode\Enums\FunctionPatternType;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\FunctionPatterns\Placer\PatternPlacerInterface;

interface PatternPlacerFactoryInterface
{
    public function createPatternPlacer(FunctionPatternType $patternType): PatternPlacerInterface;
}
