<?php

namespace Guillaumetissier\QrCode\BitString;

interface PaddingInterface extends BitStringAware
{
    public function setDataBitCount(int $dataBitCount): self;

    public function setTotalCodewords(int $totalCodewords): self;
}
