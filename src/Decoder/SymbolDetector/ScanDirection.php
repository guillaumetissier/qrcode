<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\SymbolDetector;

/**
 * Direction in which the pixels of an image are scanned, one pixel at a time.
 *
 * @internal
 */
enum ScanDirection
{
    /** From left to right, along a row of pixels */
    case ALONG_ROW;
    /** From top to bottom, along a column of pixels */
    case ALONG_COLUMN;

    /**
     * @return int change of the abscissa for one step forward
     */
    public function dx(): int
    {
        return match ($this) {
            self::ALONG_ROW => 1,
            self::ALONG_COLUMN => 0,
        };
    }

    /**
     * @return int change of the ordinate for one step forward
     */
    public function dy(): int
    {
        return match ($this) {
            self::ALONG_ROW => 0,
            self::ALONG_COLUMN => 1,
        };
    }

    /**
     * @return int the coordinate of the pixel ($x, $y) that changes along this direction
     */
    public function coordinate(int $x, int $y): int
    {
        return match ($this) {
            self::ALONG_ROW => $x,
            self::ALONG_COLUMN => $y,
        };
    }
}
