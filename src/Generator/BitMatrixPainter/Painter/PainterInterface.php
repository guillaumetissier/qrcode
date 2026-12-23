<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixPainter\Painter;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas\CanvasInterface;

interface PainterInterface
{
    public function setCanvas(CanvasInterface $canvas): self;

    public function setScale(int $scale): self;

    public function paint(BitMatrix $matrix): void;
}
