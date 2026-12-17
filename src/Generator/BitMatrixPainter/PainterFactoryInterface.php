<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixPainter;

use Guillaumetissier\QrCode\Generator\BitMatrixPainter\File\FileType;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Painter\PainterInterface;

interface PainterFactoryInterface
{
    public function createPainter(FileType $fileType): PainterInterface;

    public function createConsolePainter(): PainterInterface;
}
