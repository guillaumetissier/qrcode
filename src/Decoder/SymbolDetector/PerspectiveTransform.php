<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Exception\DecodingException;

/**
 * Projective transform of the plane (homography): the image of a flat square seen from any point of view. It maps
 * any four points, no three of them aligned, to any four others, and straight lines to straight lines.
 *
 * (x, y) is mapped to ((a x + b y + c) / (g x + h y + i), (d x + e y + f) / (g x + h y + i)).
 *
 * @internal
 */
final class PerspectiveTransform
{
    private const MIN_W = 1e-9;
    /** Below this pivot, the linear system of a fit is singular: three of the points are aligned */
    private const MIN_PIVOT = 1e-9;

    private function __construct(
        private readonly float $a,
        private readonly float $b,
        private readonly float $c,
        private readonly float $d,
        private readonly float $e,
        private readonly float $f,
        private readonly float $g,
        private readonly float $h,
        private readonly float $i
    ) {
    }

    /**
     * @param array{Point, Point, Point, Point} $from four points, in order around the quadrilateral
     * @param array{Point, Point, Point, Point} $to where they are mapped, in the same order
     * @throws DecodingException if three of the points are aligned
     */
    public static function fromQuadrilaterals(array $from, array $to): self
    {
        return self::fromUnitSquare($to)->times(self::fromUnitSquare($from)->inverse());
    }

    /**
     * The transform that maps the points $from closest to the points $to, by least squares: exact with four points,
     * an average of the measurement errors with more.
     *
     * Both sets of points are first moved around the origin and scaled to a mean distance of √2 from it, for the
     * linear system to be well conditioned whatever their coordinates.
     *
     * @param list<Point> $from at least four points, no three of them aligned
     * @param list<Point> $to where they are mapped, in the same order
     * @throws DecodingException if the points do not define a transform
     */
    public static function fit(array $from, array $to): self
    {
        if (count($from) < 4 || count($from) !== count($to)) {
            throw DecodingException::symbolNotFound();
        }
        $normalizeFrom = self::normalization($from);
        $normalizeTo = self::normalization($to);

        // a x + b y + c - g x u - h y u = u and d x + e y + f - g x v - h y v = v, for each point (x, y) -> (u, v):
        // normal equations of the least squares problem on (a, b, c, d, e, f, g, h)
        $matrix = array_fill(0, 8, array_fill(0, 8, 0.0));
        $vector = array_fill(0, 8, 0.0);
        foreach ($from as $index => $point) {
            $p = $normalizeFrom->transform($point);
            $q = $normalizeTo->transform($to[$index]);
            $rows = [
                [[$p->x(), $p->y(), 1.0, 0.0, 0.0, 0.0, -$p->x() * $q->x(), -$p->y() * $q->x()], $q->x()],
                [[0.0, 0.0, 0.0, $p->x(), $p->y(), 1.0, -$p->x() * $q->y(), -$p->y() * $q->y()], $q->y()],
            ];
            foreach ($rows as [$row, $value]) {
                for ($i = 0; $i < 8; $i++) {
                    $vector[$i] += $row[$i] * $value;
                    for ($j = 0; $j < 8; $j++) {
                        $matrix[$i][$j] += $row[$i] * $row[$j];
                    }
                }
            }
        }
        [$a, $b, $c, $d, $e, $f, $g, $h] = self::solve($matrix, $vector);

        return $normalizeTo->inverse()->times(new self($a, $b, $c, $d, $e, $f, $g, $h, 1.0))->times($normalizeFrom);
    }

    /**
     * @param list<Point> $points
     * @return self the similarity that moves the centroid of the points to the origin, at a mean distance of √2
     */
    private static function normalization(array $points): self
    {
        $centroid = new Point(0.0, 0.0);
        foreach ($points as $point) {
            $centroid = $centroid->plus($point);
        }
        $centroid = $centroid->times(1 / count($points));
        $meanDistance = array_sum(array_map(fn(Point $point): float => $point->distance($centroid), $points))
            / count($points);
        if ($meanDistance < self::MIN_W) {
            throw DecodingException::symbolNotFound();
        }
        $scale = M_SQRT2 / $meanDistance;

        return new self($scale, 0.0, -$scale * $centroid->x(), 0.0, $scale, -$scale * $centroid->y(), 0.0, 0.0, 1.0);
    }

    /**
     * Gaussian elimination with partial pivoting.
     *
     * @param list<list<float>> $matrix
     * @param list<float> $vector
     * @return list<float>
     * @throws DecodingException if the system is singular
     */
    private static function solve(array $matrix, array $vector): array
    {
        $n = count($vector);
        for ($column = 0; $column < $n; $column++) {
            $pivot = $column;
            for ($row = $column + 1; $row < $n; $row++) {
                if (abs($matrix[$row][$column]) > abs($matrix[$pivot][$column])) {
                    $pivot = $row;
                }
            }
            if (abs($matrix[$pivot][$column]) < self::MIN_PIVOT) {
                throw DecodingException::symbolNotFound();
            }
            [$matrix[$column], $matrix[$pivot]] = [$matrix[$pivot], $matrix[$column]];
            [$vector[$column], $vector[$pivot]] = [$vector[$pivot], $vector[$column]];
            for ($row = $column + 1; $row < $n; $row++) {
                $factor = $matrix[$row][$column] / $matrix[$column][$column];
                for ($k = $column; $k < $n; $k++) {
                    $matrix[$row][$k] -= $factor * $matrix[$column][$k];
                }
                $vector[$row] -= $factor * $vector[$column];
            }
        }

        $solution = array_fill(0, $n, 0.0);
        for ($row = $n - 1; $row >= 0; $row--) {
            $sum = $vector[$row];
            for ($k = $row + 1; $k < $n; $k++) {
                $sum -= $matrix[$row][$k] * $solution[$k];
            }
            $solution[$row] = $sum / $matrix[$row][$row];
        }

        return array_values($solution);
    }

    /**
     * The transform that maps (0, 0), (1, 0), (1, 1) and (0, 1) to the four given points.
     *
     * @param array{Point, Point, Point, Point} $corners
     * @throws DecodingException if three of the points are aligned
     */
    public static function fromUnitSquare(array $corners): self
    {
        [$p0, $p1, $p2, $p3] = $corners;
        // how far the quadrilateral is from a parallelogram
        $sum = $p0->minus($p1)->plus($p2)->minus($p3);
        $side1 = $p1->minus($p2);
        $side2 = $p3->minus($p2);
        $denominator = $side1->crossProduct($side2);
        if (abs($denominator) < self::MIN_PIVOT) {
            throw DecodingException::symbolNotFound();
        }
        $g = $sum->crossProduct($side2) / $denominator;
        $h = $side1->crossProduct($sum) / $denominator;

        return new self(
            $p1->x() - $p0->x() + $g * $p1->x(),
            $p3->x() - $p0->x() + $h * $p3->x(),
            $p0->x(),
            $p1->y() - $p0->y() + $g * $p1->y(),
            $p3->y() - $p0->y() + $h * $p3->y(),
            $p0->y(),
            $g,
            $h,
            1.0
        );
    }

    public function transform(Point $point): Point
    {
        $x = $point->x();
        $y = $point->y();
        $w = $this->g * $x + $this->h * $y + $this->i;
        if (abs($w) < self::MIN_W) {
            // the point is mapped to infinity (the horizon of the plane): keep it finite, far away
            $w = $w < 0 ? -self::MIN_W : self::MIN_W;
        }

        return new Point(
            ($this->a * $x + $this->b * $y + $this->c) / $w,
            ($this->d * $x + $this->e * $y + $this->f) / $w
        );
    }

    /**
     * @return self the transform that undoes this one (its adjugate: a homography is defined up to a factor)
     */
    public function inverse(): self
    {
        return new self(
            $this->e * $this->i - $this->f * $this->h,
            $this->c * $this->h - $this->b * $this->i,
            $this->b * $this->f - $this->c * $this->e,
            $this->f * $this->g - $this->d * $this->i,
            $this->a * $this->i - $this->c * $this->g,
            $this->c * $this->d - $this->a * $this->f,
            $this->d * $this->h - $this->e * $this->g,
            $this->b * $this->g - $this->a * $this->h,
            $this->a * $this->e - $this->b * $this->d
        );
    }

    /**
     * @return self the transform that applies $first, then this one
     */
    public function times(self $first): self
    {
        return new self(
            $this->a * $first->a + $this->b * $first->d + $this->c * $first->g,
            $this->a * $first->b + $this->b * $first->e + $this->c * $first->h,
            $this->a * $first->c + $this->b * $first->f + $this->c * $first->i,
            $this->d * $first->a + $this->e * $first->d + $this->f * $first->g,
            $this->d * $first->b + $this->e * $first->e + $this->f * $first->h,
            $this->d * $first->c + $this->e * $first->f + $this->f * $first->i,
            $this->g * $first->a + $this->h * $first->d + $this->i * $first->g,
            $this->g * $first->b + $this->h * $first->e + $this->i * $first->h,
            $this->g * $first->c + $this->h * $first->f + $this->i * $first->i
        );
    }
}
