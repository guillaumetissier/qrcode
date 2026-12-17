<?php

namespace Guillaumetissier\QrCode\Tests\Generator\BitMatrixPainter\Painter;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Exception\NoDataException;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Painter\ConsolePainter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ConsolePainterTest extends TestCase
{
    /**
     * @param list<string> $expectedLines
     * @throws NoDataException
     */
    #[DataProvider('dataRender')]
    public function testRender(BitMatrix $matrix, array $expectedLines): void
    {
        $expected = implode('', array_map(
            fn(string $line): string => ConsolePainter::BLACK_ON_WHITE . $line . ConsolePainter::RESET . PHP_EOL,
            $expectedLines
        ));

        $this->assertSame($expected, (new ConsolePainter())->render($matrix));
    }

    /**
     * @return array<string, array{BitMatrix, list<string>}>
     */
    public static function dataRender(): array
    {
        return [
            'two rows per line' => [
                BitMatrix::fromArray([[1, 1, 0, 0], [0, 1, 1, 0], [0, 0, 0, 0], [0, 0, 0, 0]]),
                ['▀█▄ ', '    '],
            ],
            'odd number of rows: the last one is alone' => [
                BitMatrix::fromArray([[1, 0, 1], [0, 1, 0], [1, 1, 0]]),
                ['▀▄▀', '▀▀ '],
            ],
            'margin is light, null is light' => [
                BitMatrix::fromArray(
                    [[null, null, null, null], [null, 1, 1, null], [null, 1, 0, null], [null, null, null, null]],
                    1
                ),
                [' ▄▄ ', ' ▀  '],
            ],
        ];
    }

    /**
     * @throws NoDataException
     */
    #[DataProvider('dataPaint')]
    public function testPaint(BitMatrix $matrix): void
    {
        $painter = new ConsolePainter();
        $this->expectOutputString($painter->render($matrix));
        $painter->paint($matrix);
    }

    /**
     * @return array<string, array{BitMatrix}>
     */
    public static function dataPaint(): array
    {
        return [
            '2x2' => [BitMatrix::fromArray([[1, 0], [0, 1]])],
            'with margin' => [BitMatrix::fromArray([[0, 0, 0], [0, 1, 0], [0, 0, 0]], 1)],
        ];
    }

    /**
     * @throws NoDataException
     */
    public function testRenderEmptyMatrix(): void
    {
        $this->expectException(NoDataException::class);
        (new ConsolePainter())->render(BitMatrix::fromArray([]));
    }
}
