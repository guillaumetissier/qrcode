<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec\Masker;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Spec\NonDataPositionsInterface;

interface MaskerInterface
{
    public function withFunctionPatternPositions(NonDataPositionsInterface $functionPatternPositions): static;

    public function mask(BitMatrix $originalMatrix): BitMatrix;
}
