<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec\InfoBuilder;

use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\QrCode\Enums\Version;

interface VersionInfoBuilderInterface
{
    public function setVersion(Version $version): self;

    public function build(): ?BitStringInterface;
}
