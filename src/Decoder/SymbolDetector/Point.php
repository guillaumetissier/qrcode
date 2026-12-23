<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\SymbolDetector;

use Stringable;

/**
 * A point of an image, or a displacement between two points, in pixels. Unlike Position (a module of a symbol,
 * integer coordinates), its coordinates are not rounded: the pixel (x, y) covers the points from (x, y) to
 * (x + 1, y + 1), excluded.
 *
 * @internal
 */
final class Point implements Stringable
{
    public function __construct(private readonly float $x, private readonly float $y)
    {
    }

    public function x(): float
    {
        return $this->x;
    }

    public function y(): float
    {
        return $this->y;
    }

    /**
     * @return int abscissa of the pixel the point is in
     */
    public function pixelX(): int
    {
        return (int) floor($this->x);
    }

    /**
     * @return int ordinate of the pixel the point is in
     */
    public function pixelY(): int
    {
        return (int) floor($this->y);
    }

    public function plus(self $displacement): self
    {
        return new self($this->x + $displacement->x, $this->y + $displacement->y);
    }

    /**
     * @return self the displacement from $origin to this point
     */
    public function minus(self $origin): self
    {
        return new self($this->x - $origin->x, $this->y - $origin->y);
    }

    public function times(float $factor): self
    {
        return new self($this->x * $factor, $this->y * $factor);
    }

    /**
     * @return float length of this displacement
     */
    public function length(): float
    {
        return hypot($this->x, $this->y);
    }

    public function distance(self $other): float
    {
        return $this->minus($other)->length();
    }

    /**
     * @return float z component of the cross product of the two displacements: positive when $other is clockwise
     *     from this one, as the y axis of an image points down
     */
    public function crossProduct(self $other): float
    {
        return $this->x * $other->y - $this->y * $other->x;
    }

    public function __toString(): string
    {
        return sprintf('(%.1f, %.1f)', $this->x, $this->y);
    }
}
