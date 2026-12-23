<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas;

use Guillaumetissier\QrCode\Generator\Commands\Output\OutputOptionsInterface;

interface CanvasInterface
{
    public function withOutputOptions(OutputOptionsInterface $outputOptions): CanvasInterface;

    public function addColorToPalette(string $colorName, int $red, int $green, int $blue): self;

    /**
     * Paints the rectangle between the corners ($x1, $y1) and ($x2, $y2), the second corner excluded: it is
     * abs($x2 - $x1) wide and abs($y2 - $y1) high.
     */
    public function paintRectangle(string $colorName, int $x1, int $y1, int $x2, int $y2): bool;

    public function output(): bool;
}
