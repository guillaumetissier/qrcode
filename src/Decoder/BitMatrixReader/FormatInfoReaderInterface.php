<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\BitMatrixReader;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\Mask;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\DecodingException;

interface FormatInfoReaderInterface
{
    /**
     * @return array{ErrorCorrectionLevel, Mask}
     * @throws DecodingException
     */
    public function read(BitMatrix $matrix, Version $version): array;
}
