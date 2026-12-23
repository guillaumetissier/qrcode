<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\SymbolDetector;

use Guillaumetissier\QrCode\Decoder\SymbolDetector\PerspectiveTransform;
use Guillaumetissier\QrCode\Decoder\SymbolDetector\Point;
use Guillaumetissier\QrCode\Exception\DecodingException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PerspectiveTransformTest extends TestCase
{
    private const SQUARE = [[0, 0], [10, 0], [10, 10], [0, 10]];
    private const TRAPEZOID = [[30, 20], [90, 25], [110, 100], [10, 95]];

    /**
     * @param list<array{int, int}> $from
     * @param list<array{int, int}> $to
     */
    #[DataProvider('dataFromQuadrilaterals')]
    public function testFromQuadrilaterals(array $from, array $to): void
    {
        $transform = PerspectiveTransform::fromQuadrilaterals(self::quad($from), self::quad($to));

        $this->assertPointsMapped($transform, self::quad($from), self::quad($to), 1e-6);
    }

    /**
     * @return array<string, array{list<array{int, int}>, list<array{int, int}>}>
     */
    public static function dataFromQuadrilaterals(): array
    {
        return [
            'scale and translation' => [self::SQUARE, [[5, 5], [25, 5], [25, 25], [5, 25]]],
            'rotation' => [self::SQUARE, [[10, 0], [10, 10], [0, 10], [0, 0]]],
            'perspective' => [self::SQUARE, self::TRAPEZOID],
            'quadrilateral to quadrilateral' => [self::TRAPEZOID, [[0, 0], [50, 10], [40, 60], [5, 40]]],
        ];
    }

    public function testFromUnitSquare(): void
    {
        $corners = self::quad(self::TRAPEZOID);

        $transform = PerspectiveTransform::fromUnitSquare($corners);

        $unit = self::quad([[0, 0], [1, 0], [1, 1], [0, 1]]);
        $this->assertPointsMapped($transform, $unit, $corners, 1e-6);
    }

    public function testFromUnitSquareWithAlignedPoints(): void
    {
        $this->expectException(DecodingException::class);

        PerspectiveTransform::fromUnitSquare(self::quad([[0, 0], [1, 1], [2, 2], [3, 3]]));
    }

    public function testInverse(): void
    {
        $transform = PerspectiveTransform::fromQuadrilaterals(self::quad(self::SQUARE), self::quad(self::TRAPEZOID));
        $points = self::quad([[0, 0], [5, 5], [3, 8], [12, -2]]);

        $inverse = $transform->inverse();

        foreach ($points as $point) {
            $back = $inverse->transform($transform->transform($point));
            $this->assertEqualsWithDelta($point->x(), $back->x(), 1e-6);
            $this->assertEqualsWithDelta($point->y(), $back->y(), 1e-6);
        }
    }

    public function testTimes(): void
    {
        $square = self::quad(self::SQUARE);
        $double = PerspectiveTransform::fromQuadrilaterals($square, self::quad([[0, 0], [20, 0], [20, 20], [0, 20]]));
        $shift = PerspectiveTransform::fromQuadrilaterals($square, self::quad([[5, 0], [15, 0], [15, 10], [5, 10]]));

        // the argument is applied first
        $this->assertEqualsWithDelta(12.0, $shift->times($double)->transform(new Point(3.5, 0))->x(), 1e-9);
        $this->assertEqualsWithDelta(17.0, $double->times($shift)->transform(new Point(3.5, 0))->x(), 1e-9);
    }

    public function testFitWithFourPointsIsExact(): void
    {
        $from = self::quad(self::SQUARE);
        $to = self::quad(self::TRAPEZOID);

        $transform = PerspectiveTransform::fit($from, $to);

        $this->assertPointsMapped($transform, $from, $to, 1e-6);
    }

    public function testFitAveragesTheErrorsOfMorePoints(): void
    {
        $exact = PerspectiveTransform::fromQuadrilaterals(self::quad(self::SQUARE), self::quad(self::TRAPEZOID));
        $from = [];
        $to = [];
        $expected = [];
        foreach ([0, 5, 10] as $x) {
            foreach ([0, 5, 10] as $y) {
                $from[] = $point = new Point($x, $y);
                $expected[] = $image = $exact->transform($point);
                // half a pixel of error, in alternating directions
                $to[] = $image->plus(new Point(count($from) % 2 === 0 ? 0.5 : -0.5, count($from) % 3 === 0 ? 0.5 : 0));
            }
        }

        $transform = PerspectiveTransform::fit($from, $to);

        // closer to the exact transform than the errors of the points (0.7 pixel at most) could move a single one
        $this->assertPointsMapped($transform, $from, $expected, 0.7);
    }

    /**
     * @param list<array{int, int}> $from
     * @param list<array{int, int}> $to
     */
    #[DataProvider('dataFitFailure')]
    public function testFitFailure(array $from, array $to): void
    {
        $this->expectException(DecodingException::class);

        PerspectiveTransform::fit(self::points($from), self::points($to));
    }

    /**
     * @return array<string, array{list<array{int, int}>, list<array{int, int}>}>
     */
    public static function dataFitFailure(): array
    {
        $three = [[0, 0], [10, 0], [10, 10]];
        $aligned = [[0, 0], [1, 1], [2, 2], [3, 3]];
        $same = [[4, 4], [4, 4], [4, 4], [4, 4]];

        return [
            'no point' => [[], []],
            '3 points' => [$three, $three],
            'count mismatch' => [self::SQUARE, $three],
            'aligned points' => [$aligned, self::SQUARE],
            'identical points' => [$same, self::SQUARE],
            'identical target points' => [self::SQUARE, $same],
        ];
    }

    #[DataProvider('dataTransformOnTheHorizon')]
    public function testTransformOnTheHorizon(float $y): void
    {
        // this trapezoid gives w = y + 1: the line y = -1 is mapped to infinity
        $transform = PerspectiveTransform::fromUnitSquare(self::quad([[0, 0], [4, 0], [3, 2], [1, 2]]));

        $point = $transform->transform(new Point(0.5, $y));

        $this->assertTrue(is_finite($point->x()));
        $this->assertTrue(is_finite($point->y()));
        $this->assertGreaterThan(1e6, $point->length());
    }

    /**
     * @return array<string, array{float}>
     */
    public static function dataTransformOnTheHorizon(): array
    {
        return [
            'on the horizon' => [-1.0],
            'just before it' => [-1.0 + 1e-12],
            'just beyond it' => [-1.0 - 1e-12],
        ];
    }

    /**
     * @param list<array{int, int}> $coordinates
     * @return list<Point>
     */
    private static function points(array $coordinates): array
    {
        $points = [];
        foreach ($coordinates as [$x, $y]) {
            $points[] = new Point($x, $y);
        }

        return $points;
    }

    /**
     * @param list<array{int, int}> $points
     * @return array{Point, Point, Point, Point}
     */
    private static function quad(array $points): array
    {
        return [
            new Point($points[0][0], $points[0][1]),
            new Point($points[1][0], $points[1][1]),
            new Point($points[2][0], $points[2][1]),
            new Point($points[3][0], $points[3][1]),
        ];
    }

    /**
     * @param array<int, Point> $from
     * @param array<int, Point> $to
     */
    private function assertPointsMapped(PerspectiveTransform $transform, array $from, array $to, float $delta): void
    {
        foreach ($from as $index => $point) {
            $image = $transform->transform($point);
            $this->assertEqualsWithDelta($to[$index]->x(), $image->x(), $delta, "x of point $index");
            $this->assertEqualsWithDelta($to[$index]->y(), $image->y(), $delta, "y of point $index");
        }
    }
}
