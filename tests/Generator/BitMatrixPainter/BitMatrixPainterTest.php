<?php

namespace Guillaumetissier\QrCode\Tests\Generator\BitMatrixPainter;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Exception\InvalidOutputOptionsException;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Exception\UnhandledFileTypeException;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\BitMatrixPainter;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Painter\ConsolePainter;
use Guillaumetissier\QrCode\Generator\Commands\Output\OutputOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BitMatrixPainterTest extends TestCase
{
    /**
     * @param array<string, int> $options
     * @throws InvalidOutputOptionsException
     * @throws MissingInfoException
     * @throws UnhandledFileTypeException
     */
    #[DataProvider('dataPaint')]
    public function testPaint(array $options, BitMatrix $matrix): void
    {
        $this->expectOutputString((new ConsolePainter())->render($matrix));

        BitMatrixPainter::create()
            ->withOutputOptions(new OutputOptions($options))
            ->paint($matrix);
    }

    /**
     * @return array<string, array{array<string, int>, BitMatrix}>
     */
    public static function dataPaint(): array
    {
        return [
            'no option: console' => [[], BitMatrix::fromArray([[1, 0], [0, 1]])],
            'scale is ignored in the console' => [
                [OutputOptions::SCALE => 5],
                BitMatrix::fromArray([[0, 0, 0, 0], [0, 1, 1, 0], [0, 1, 0, 0], [0, 0, 0, 0]], 1),
            ],
        ];
    }
}
