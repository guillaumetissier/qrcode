<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixPainter\Painter;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas\CanvasInterface;

interface PainterInterface
{
    public function withCanvas(CanvasInterface $canvas): self;

    public function withScale(int $scale): self;

    public function paint(BitMatrix $matrix): void;
}
