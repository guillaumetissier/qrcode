<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec\DataCodewordsCounter;

use Guillaumetissier\QrCode\Spec\DataCodewordsCounter\DataCodewordsCounterInterface;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

interface DataCodewordsCounterFactoryInterface
{
    public function getDataCodewordsCounter(ErrorCorrectionLevel $errorCorrectionLevel): DataCodewordsCounterInterface;
}
