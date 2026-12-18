<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder;

use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\DecodingException;

interface DataDecoderInterface
{
    /**
     * @param list<int> $dataCodewords data codewords, corrected and in order
     * @return string the decoded text, in UTF-8
     * @throws DecodingException
     */
    public function decode(array $dataCodewords, Version $version): string;
}
