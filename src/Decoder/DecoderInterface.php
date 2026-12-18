<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder;

use Guillaumetissier\QrCode\Decoder\BitMatrixReader\SymbolCodewords;
use Guillaumetissier\QrCode\Exception\DecodingException;

interface DecoderInterface
{
    /**
     * @throws DecodingException
     */
    public function decode(SymbolCodewords $symbolCodewords): DecodedQrCode;
}
