<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec\FunctionPatternPositions;

use Generator;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\MissingInfoException;

interface PatternPositionsInterface
{
    /**
     * @return Generator<Position>
     * @throws MissingInfoException
     */
    public function positions(): Generator;

    public function withVersion(Version $version): self;
}
