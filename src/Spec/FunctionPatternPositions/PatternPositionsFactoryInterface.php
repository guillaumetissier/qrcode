<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec\FunctionPatternPositions;

use Guillaumetissier\QrCode\Spec\FunctionPatternPositions\PatternPositionsInterface;
use Guillaumetissier\QrCode\Enums\FunctionPatternType;

interface PatternPositionsFactoryInterface
{
    public function createPatternPositions(FunctionPatternType $patternType): PatternPositionsInterface;
}
