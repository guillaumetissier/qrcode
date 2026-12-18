<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\BitMatrixReader;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Enums\Mask;
use Guillaumetissier\QrCode\Enums\Version;

interface DataCodewordReaderInterface
{
    /**
     * @return list<int> the codewords, in the order they are placed in the symbol
     */
    public function read(BitMatrix $matrix, Version $version, Mask $mask, int $numCodewords): array;
}
