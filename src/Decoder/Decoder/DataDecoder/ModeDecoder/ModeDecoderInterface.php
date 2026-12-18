<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder\ModeDecoder;

use Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder\BitReader;
use Guillaumetissier\QrCode\Exception\DecodingException;

interface ModeDecoderInterface
{
    /**
     * @param int $count number of characters (bytes in byte mode), given by the character count indicator
     * @return string the characters (the raw bytes in byte mode)
     * @throws DecodingException
     */
    public function decode(BitReader $reader, int $count): string;
}
