<?php

namespace Guillaumetissier\QrCode\Tests\Generator\BitMatrixPainter\Painter;

use ArrayObject;
use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas\CanvasInterface;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Painter\ImagePainter;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Exception\NoDataException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ImagePainterTest extends TestCase
{
    private CanvasInterface&MockObject $canvas;
    private ImagePainter $painter;

    protected function setUp(): void
    {
        $this->canvas = $this->createMock(CanvasInterface::class);
        $this->painter = new ImagePainter();
    }

    public function testSetCanvasReturnsFluentInterface(): void
    {
        $this->assertSame($this->painter, $this->painter->setCanvas($this->canvas));
    }

    public function testSetScaleReturnsFluentInterface(): void
    {
        $this->assertSame($this->painter, $this->painter->setScale(5));
    }

    public function testSetScaleThrowsExceptionForZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Scale must be a positive integer');

        $this->painter->setScale(0);
    }

    public function testSetScaleThrowsExceptionForNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Scale must be a positive integer');

        $this->painter->setScale(-5);
    }

    public function testPaintThrowsExceptionWhenCanvasNotSet(): void
    {
        $matrix = BitMatrix::zeros(10);

        $this->expectException(MissingInfoException::class);

        $this->painter->paint($matrix);
    }

    public function testPaintThrowsExceptionForEmptyMatrix(): void
    {
        $matrix = BitMatrix::fromArray([]);

        $this->expectException(NoDataException::class);

        $this->painter->setCanvas($this->canvas)->paint($matrix);
    }

    public function testPaintDrawsBackgroundRectangle(): void
    {
        $matrix = BitMatrix::empty(5);

        $this->canvas
            ->expects($this->once())
            ->method('paintRectangle')
            ->with('white', 0, 0, 50, 50); // 5 * 10 (default scale)

        $this->painter
            ->setCanvas($this->canvas)
            ->paint($matrix);
    }

    public function testPaintDrawsBackgroundWithCustomScale(): void
    {
        $matrix = BitMatrix::empty(5);

        $this->canvas
            ->expects($this->once())
            ->method('paintRectangle')
            ->with('white', 0, 0, 100, 100); // 5 * 20 (custom scale)

        $this->painter
            ->setCanvas($this->canvas)
            ->setScale(20)
            ->paint($matrix);
    }

    public function testPaintDrawsSingleBlackModule(): void
    {
        $matrix = BitMatrix::fromArray([[1, 0, 0], [0, 0, 0], [0, 0, 0]]);

        $this->assertRectanglesPainted([
            ['white', 0, 0, 30, 30], // background
            ['black', 0, 0, 10, 10],
        ], $matrix);
    }

    public function testPaintIgnoresWhiteModules(): void
    {
        $matrix = BitMatrix::zeros(2); // white modules only: nothing painted but the background

        $this->canvas
            ->expects($this->once()) // Only background
            ->method('paintRectangle')
            ->with('white', 0, 0, 20, 20);

        $this->painter
            ->setCanvas($this->canvas)
            ->paint($matrix);
    }

    public function testPaintDrawsMultipleBlackModules(): void
    {
        // dark modules at (0,0), (1,1) and (2,2)
        $matrix = BitMatrix::fromArray([[1, 0, 0], [0, 1, 0], [0, 0, 1]]);

        $this->assertRectanglesPainted([
            ['white', 0, 0, 30, 30], // background
            ['black', 0, 0, 10, 10],
            ['black', 10, 10, 20, 20],
            ['black', 20, 20, 30, 30],
        ], $matrix);
    }

    public function testPaintWithCustomScaleCalculatesCorrectCoordinates(): void
    {
        // dark modules in the first column
        $matrix = BitMatrix::fromArray([[1, 0], [1, 0]]);

        $this->assertRectanglesPainted([
            ['white', 0, 0, 10, 10], // background: 2 modules of 5 pixels
            ['black', 0, 0, 5, 5],
            ['black', 0, 5, 5, 10],
        ], $matrix, 5);
    }

    public function testPaintHandlesLargeMatrix(): void
    {
        $even = array_merge(...array_fill(0, 50, [1, 0]));
        $odd = array_merge(...array_fill(0, 50, [0, 1]));
        $checkerboard = array_merge(...array_fill(0, 50, [$even, $odd]));

        $this->canvas
            ->expects($this->exactly(1 + 5000)) // background, and half of the 100 x 100 modules
            ->method('paintRectangle')
            ->willReturn(true);

        $this->painter
            ->setCanvas($this->canvas)
            ->setScale(1)
            ->paint(BitMatrix::fromArray($checkerboard));
    }

    /**
     * @param list<array{string, int, int, int, int}> $expected color and corners of each rectangle, in order
     */
    private function assertRectanglesPainted(array $expected, BitMatrix $matrix, int $scale = 10): void
    {
        $painted = new ArrayObject();
        $this->canvas
            ->method('paintRectangle')
            ->willReturnCallback(function (string $color, int $x1, int $y1, int $x2, int $y2) use ($painted): bool {
                $painted->append([$color, $x1, $y1, $x2, $y2]);

                return true;
            });

        $this->painter->setCanvas($this->canvas)->setScale($scale)->paint($matrix);

        $this->assertSame($expected, $painted->getArrayCopy());
    }

    public function testFluentInterfaceChaining(): void
    {
        $this->assertSame(
            $this->painter,
            $this->painter->setCanvas($this->canvas)->setScale(7)
        );
    }
}
