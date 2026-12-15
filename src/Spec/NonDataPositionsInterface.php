<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec;

use Guillaumetissier\QrCode\Common\Position;

interface NonDataPositionsInterface
{
    public function addPosition(Position $position): self;

    public function isAFunctionPatternPosition(Position $position): bool;
}
