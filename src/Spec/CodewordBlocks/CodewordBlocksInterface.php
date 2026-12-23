<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec\CodewordBlocks;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

interface CodewordBlocksInterface
{
    public function setErrorCorrectionLevel(ErrorCorrectionLevel $errorCorrectionLevel): self;

    /**
     * @return list<array{int, ErrorCorrectionCodePerBlock}>
     */
    public function getBlocks(): array;
}
