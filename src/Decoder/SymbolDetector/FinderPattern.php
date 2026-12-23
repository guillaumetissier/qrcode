<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\SymbolDetector;

/**
 * A finder pattern found in an image: its center, in pixels, and the size of its modules.
 *
 * @internal
 */
final class FinderPattern
{
    /**
     * @param int $count number of scan lines it was found on
     */
    public function __construct(
        private readonly float $x,
        private readonly float $y,
        private readonly float $moduleSize,
        private readonly int $count = 1
    ) {
    }

    public function x(): float
    {
        return $this->x;
    }

    public function y(): float
    {
        return $this->y;
    }

    public function moduleSize(): float
    {
        return $this->moduleSize;
    }

    public function count(): int
    {
        return $this->count;
    }

    /**
     * @return bool true if the pattern found at ($x, $y) is this one
     */
    public function isNear(float $x, float $y, float $moduleSize): bool
    {
        return abs($x - $this->x) <= $this->moduleSize
            && abs($y - $this->y) <= $this->moduleSize
            && abs($moduleSize - $this->moduleSize) <= max(1.0, $this->moduleSize / 2);
    }

    /**
     * @return self this pattern, with one more scan line it was found on
     */
    public function combine(float $x, float $y, float $moduleSize): self
    {
        $count = $this->count + 1;

        return new self(
            ($this->count * $this->x + $x) / $count,
            ($this->count * $this->y + $y) / $count,
            ($this->count * $this->moduleSize + $moduleSize) / $count,
            $count
        );
    }

    public function distance(self $other): float
    {
        return hypot($this->x - $other->x, $this->y - $other->y);
    }
}
