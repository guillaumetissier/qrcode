<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\BitString;

use Guillaumetissier\QrCode\Enums\Mode;
use Guillaumetissier\QrCode\Enums\Version;

interface CharCountIndicatorInterface extends BitStringAwareInterface
{
    public function setMode(Mode $mode): self;

    public function setVersion(Version $version): self;

    public function setData(string $data): self;
}
