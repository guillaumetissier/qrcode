<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder;

use Guillaumetissier\QrCode\Decoder\Decoder\Deinterleaver\CodewordBlock;
use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\ReedSolomon\DecodedCodeword;

interface ErrorCorrectorInterface
{
    /**
     * @param int $index index of the block, for the error message
     * @throws DecodingException
     */
    public function correct(CodewordBlock $block, int $index): DecodedCodeword;
}
