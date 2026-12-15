<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixPainter;

use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas\CanvasInterface;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\File\FileType;

interface CanvasFactoryInterface
{
    public function createCanvas(FileType $fileType, int $imageSize): CanvasInterface;
}
