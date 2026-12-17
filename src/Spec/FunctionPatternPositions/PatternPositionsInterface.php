<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec\FunctionPatternPositions;

use Generator;
use Guillaumetissier\QrCode\Enums\Version;

interface PatternPositionsInterface
{
    public function positions(): Generator;

    public function withVersion(Version $version): self;
}
