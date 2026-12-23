<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\SymbolDetector;

/**
 * Direction in which the pixels of an image are scanned, one pixel at a time. The y axis of an image points down.
 *
 * @internal
 */
enum ScanDirection
{
    case RIGHT;
    case LEFT;
    case DOWN;
    case UP;

    /**
     * @return int change of the abscissa for one step
     */
    public function dx(): int
    {
        return match ($this) {
            self::RIGHT => 1,
            self::LEFT => -1,
            self::DOWN, self::UP => 0,
        };
    }

    /**
     * @return int change of the ordinate for one step
     */
    public function dy(): int
    {
        return match ($this) {
            self::RIGHT, self::LEFT => 0,
            self::DOWN => 1,
            self::UP => -1,
        };
    }

    public function opposite(): self
    {
        return match ($this) {
            self::RIGHT => self::LEFT,
            self::LEFT => self::RIGHT,
            self::DOWN => self::UP,
            self::UP => self::DOWN,
        };
    }

    /**
     * @return int the coordinate of the pixel ($x, $y) that changes along this direction
     */
    public function coordinate(int $x, int $y): int
    {
        return match ($this) {
            self::RIGHT, self::LEFT => $x,
            self::DOWN, self::UP => $y,
        };
    }
}
