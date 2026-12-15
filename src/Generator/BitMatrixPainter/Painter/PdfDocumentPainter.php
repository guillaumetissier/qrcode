<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixPainter\Painter;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas\CanvasInterface;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas\PdfDocument;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Exception\NoDataException;

final class PdfDocumentPainter implements PainterInterface
{
    private const DEFAULT_SCALE = 10;

    /**
     * Minimal blank space kept around the symbol (quiet zone included), in millimetres
     */
    private const PAGE_MARGIN = 10;

    private const COLOR_FOREGROUND = 'black';

    private ?CanvasInterface $canvas = null;

    /**
     * Maximal size of a module, in millimetres
     */
    private int $scale = self::DEFAULT_SCALE;

    public function withCanvas(CanvasInterface $canvas): self
    {
        $this->canvas = $canvas;

        return $this;
    }

    public function withScale(int $scale): self
    {
        if ($scale <= 0) {
            throw new \InvalidArgumentException('Scale must be a positive integer');
        }

        $this->scale = $scale;

        return $this;
    }

    /**
     * Paint the dark modules. On a PDF page, the module size is reduced so that the symbol fits
     * in the page, and the symbol is centred.
     *
     * @throws MissingInfoException
     * @throws NoDataException
     */
    public function paint(BitMatrix $matrix): void
    {
        if ($this->canvas === null) {
            throw MissingInfoException::missingInfo('canvas', self::class);
        }

        if (0 === $matrix->size()) {
            throw new NoDataException();
        }

        $modules = $matrix->size(true);
        $moduleSize = $this->scale;
        $left = 0;
        $top = 0;

        if ($this->canvas instanceof PdfDocument) {
            $printableSize = min($this->canvas->width(), $this->canvas->height()) - 2 * self::PAGE_MARGIN;
            $moduleSize = max(1, min($this->scale, intdiv($printableSize, $modules)));
            $symbolSize = $modules * $moduleSize;
            $left = intdiv($this->canvas->width() - $symbolSize, 2);
            $top = intdiv($this->canvas->height() - $symbolSize, 2);
        }

        foreach ($matrix->values(true) as $positionValue) {
            [$position, $value] = $positionValue;

            if ($value) {
                $x1 = $left + $position->col() * $moduleSize;
                $y1 = $top + $position->row() * $moduleSize;
                $this->canvas->paintRectangle(
                    self::COLOR_FOREGROUND,
                    $x1,
                    $y1,
                    $x1 + $moduleSize,
                    $y1 + $moduleSize
                );
            }
        }
    }
}
