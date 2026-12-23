<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec\DataCodewordsCounter;

use Guillaumetissier\QrCode\Enums\Version;

interface DataCodewordsCounterInterface
{
    public function setVersion(?Version $version): self;

    public function count(): int;
}
