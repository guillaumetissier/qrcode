<?php

namespace Guillaumetissier\QrCode\BitString;

interface PaddingInterface extends BitStringAwareInterface
{
    public function setDataBitCount(int $dataBitCount): self;

    public function setTotalCodewords(int $totalCodewords): self;
}
