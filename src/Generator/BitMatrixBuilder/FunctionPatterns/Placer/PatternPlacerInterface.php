<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixBuilder\FunctionPatterns\Placer;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Spec\NonDataPositionsInterface;
use Guillaumetissier\QrCode\Enums\Version;

interface PatternPlacerInterface
{
    public function withVersion(Version $version): self;

    public function place(BitMatrix $matrix, NonDataPositionsInterface $functionPatternPositions): void;
}
