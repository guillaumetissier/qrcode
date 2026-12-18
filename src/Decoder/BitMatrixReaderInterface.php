<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Decoder\BitMatrixReader\SymbolCodewords;
use Guillaumetissier\QrCode\Exception\DecodingException;

interface BitMatrixReaderInterface
{
    /**
     * @throws DecodingException
     */
    public function read(BitMatrix $matrix): SymbolCodewords;
}
