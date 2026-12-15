<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec\CodewordBlocks;

use Guillaumetissier\QrCode\Spec\CodewordBlocks\CodewordBlocksInterface;
use Guillaumetissier\QrCode\Enums\Version;

interface CodewordBlocksFactoryInterface
{
    public function getCodewordBlocks(Version $version): CodewordBlocksInterface;
}
