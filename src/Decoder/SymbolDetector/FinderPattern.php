<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\SymbolDetector;

/**
 * A finder pattern found in an image: its center and the size of its modules, in pixels.
 *
 * @internal
 */
final class FinderPattern
{
    /**
     * @param int $count number of scan lines it was found on
     */
    public function __construct(
        private readonly Point $center,
        private readonly float $moduleSize,
        private readonly int $count = 1
    ) {
    }

    public function center(): Point
    {
        return $this->center;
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
     * @return bool true if the pattern found at $center is this one
     */
    public function isNear(Point $center, float $moduleSize): bool
    {
        return abs($center->x() - $this->center->x()) <= $this->moduleSize
            && abs($center->y() - $this->center->y()) <= $this->moduleSize
            && abs($moduleSize - $this->moduleSize) <= max(1.0, $this->moduleSize / 2);
    }

    /**
     * @return self this pattern, with one more scan line it was found on: the averages of the centers and of the
     *     module sizes
     */
    public function combine(Point $center, float $moduleSize): self
    {
        $count = $this->count + 1;

        return new self(
            $this->center->times($this->count)->plus($center)->times(1 / $count),
            ($this->count * $this->moduleSize + $moduleSize) / $count,
            $count
        );
    }

    public function distance(self $other): float
    {
        return $this->center->distance($other->center);
    }
}
