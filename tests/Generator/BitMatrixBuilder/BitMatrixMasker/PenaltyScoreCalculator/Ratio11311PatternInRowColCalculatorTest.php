<?php

namespace Guillaumetissier\QrCode\Tests\Generator\BitMatrixBuilder\BitMatrixMasker\PenaltyScoreCalculator;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\BitMatrixMasker\PenaltyScoreCalculator\{
    Ratio11311PatternInRowColCalculator,
};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class Ratio11311PatternInRowColCalculatorTest extends TestCase
{
    /**
     * @param list<string> $rows first rows of a square matrix, the other rows are light
     */
    #[DataProvider('dataCalculateScore')]
    public function testCalculateScore(array $rows, int $expectedScore): void
    {
        $size = strlen($rows[0]);
        $rows = array_pad($rows, $size, str_repeat('0', $size));
        $matrix = BitMatrix::fromArray(array_map(
            fn (string $row): array => array_map('intval', str_split($row)),
            $rows
        ));

        $this->assertSame($expectedScore, (new Ratio11311PatternInRowColCalculator())->calculateScore($matrix));
    }

    /**
     * ISO/IEC 18004:2015 §7.8.3.1, table 11: N3 = 40 for each 1:1:3:1:1 pattern preceded or followed by
     * 4 light modules.
     *
     * @return array<string, array{list<string>, int}>
     */
    public static function dataCalculateScore(): array
    {
        $column = array_map(fn (string $bit): string => $bit . str_repeat('0', 10), str_split('10111010000'));

        return [
            'all light' => [['00000000000'], 0],
            'pattern followed by 4 light modules' => [['10111010000'], 40],
            'pattern preceded by 4 light modules' => [['00001011101'], 40],
            'pattern with light modules on both sides counts once' => [['000010111010000'], 40],
            'pattern without 4 light modules on either side' => [['111110111011111'], 0],
            'light area outside the symbol' => [['0010111010011'], 40],
            'inverse pattern is not penalised' => [['01000101111'], 0],
            'pattern in a column' => [$column, 40],
            'two patterns in a row' => [['1011101000010111010'], 80],
        ];
    }
}
