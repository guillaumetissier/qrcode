<?php

namespace Guillaumetissier\QrCode\BitString;

interface PaddingInterface extends BitStringInterface
{
    public function setDataBitCount(int $dataBitCount): self;

    public function setTotalCodewords(int $totalCodewords): self;
}
