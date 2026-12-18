<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\BitMatrixReader;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\DecodingException;

interface VersionInfoReaderInterface
{
    /**
     * @param Version $versionFromSize the version given by the size of the symbol
     * @throws DecodingException
     */
    public function read(BitMatrix $matrix, Version $versionFromSize): Version;
}
