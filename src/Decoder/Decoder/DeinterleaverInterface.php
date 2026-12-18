<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder;

use Guillaumetissier\QrCode\Decoder\Decoder\Deinterleaver\CodewordBlock;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\Version;

interface DeinterleaverInterface
{
    /**
     * @param list<int> $codewords
     * @return list<CodewordBlock>
     */
    public function deinterleave(array $codewords, Version $version, ErrorCorrectionLevel $errorCorrectionLevel): array;
}
