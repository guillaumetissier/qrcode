<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec\FunctionPatternPositions;

use Generator;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Common\VersionDependentTrait;
use Guillaumetissier\QrCode\Enums\Version;

abstract class AbstractPatternPositions implements PatternPositionsInterface
{
    use VersionDependentTrait;

    /**
     * @return Generator<Position>
     */
    abstract public function positions(): Generator;
}
