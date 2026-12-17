<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixPainter\Painter;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Exception\NoDataException;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas\CanvasInterface;

/**
 * Prints the QR code in a terminal.
 *
 * Each character holds two modules, one above the other, so that the symbol keeps its square shape
 * (a character is about twice as high as wide). The quiet zone (the margin of the matrix) is included,
 * and the colors are forced to black on white, so that the symbol can be scanned whatever the terminal theme.
 */
final class ConsolePainter implements PainterInterface
{
    public const BLACK_ON_WHITE = "\e[30;107m";
    public const RESET = "\e[0m";

    private const BOTH_DARK = '█';
    private const UPPER_DARK = '▀';
    private const LOWER_DARK = '▄';
    private const BOTH_LIGHT = ' ';

    public function withCanvas(CanvasInterface $canvas): self
    {
        return $this;
    }

    public function withScale(int $scale): self
    {
        return $this;
    }

    /**
     * @throws NoDataException
     */
    public function paint(BitMatrix $matrix): void
    {
        echo $this->render($matrix);
    }

    /**
     * @throws NoDataException
     */
    public function render(BitMatrix $matrix): string
    {
        if (0 === $matrix->size()) {
            throw new NoDataException();
        }

        $rows = $matrix->toArray(true);
        $size = count($rows);
        $output = '';

        for ($row = 0; $row < $size; $row += 2) {
            $line = '';
            for ($col = 0; $col < $size; $col++) {
                $upper = ($rows[$row][$col] ?? null) === 1;
                $lower = ($rows[$row + 1][$col] ?? null) === 1;
                $line .= match (true) {
                    $upper && $lower => self::BOTH_DARK,
                    $upper => self::UPPER_DARK,
                    $lower => self::LOWER_DARK,
                    default => self::BOTH_LIGHT,
                };
            }
            $output .= self::BLACK_ON_WHITE . $line . self::RESET . PHP_EOL;
        }

        return $output;
    }
}
