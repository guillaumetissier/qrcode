<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\Encoder;

use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\QrCode\Generator\Encoder\DataSplitter\DataBlockInterface;

interface DataAssemblerInterface
{
    /**
     * @param DataBlockInterface[] $dataBlocks
     * @param BitStringInterface[] $ecBlocks
     * @return BitStringInterface
     */
    public function assemble(array $dataBlocks, array $ecBlocks): BitStringInterface;
}
