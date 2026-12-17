<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixBuilder;

use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Spec\NonDataPositionsInterface;

interface DataCodewordPlacerInterface
{
    public function withData(BitStringInterface $data): self;

    public function place(BitMatrix $matrix, NonDataPositionsInterface $functionPatternPositions): void;
}
