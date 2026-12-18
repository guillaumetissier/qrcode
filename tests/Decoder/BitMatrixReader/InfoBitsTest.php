<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\BitMatrixReader;

use Guillaumetissier\QrCode\Decoder\BitMatrixReader\InfoBits;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InfoBitsTest extends TestCase
{
    #[DataProvider('dataHammingDistance')]
    public function testHammingDistance(string $a, string $b, int $expected): void
    {
        $this->assertSame($expected, InfoBits::hammingDistance($a, $b));
    }

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function dataHammingDistance(): array
    {
        return [
            'equal' => ['101010000010010', '101010000010010', 0],
            'one bit' => ['101010000010010', '101010000010011', 1],
            'all bits' => ['0000', '1111', 4],
            'different lengths' => ['01', '011', PHP_INT_MAX],
        ];
    }

    /**
     * @param list<string> $readBits
     * @param array<int|string, string> $candidates
     */
    #[DataProvider('dataClosest')]
    public function testClosest(array $readBits, array $candidates, int $maxErrors, ?string $expected): void
    {
        $this->assertSame($expected, InfoBits::closest($readBits, $candidates, $maxErrors));
    }

    /**
     * @return array<string, array{list<string>, array<int|string, string>, int, string|null}>
     */
    public static function dataClosest(): array
    {
        $candidates = ['000000' => 'A', '111000' => 'B', '000111' => 'C'];

        return [
            'exact copy' => [['111000'], $candidates, 1, 'B'],
            'one error' => [['110000'], $candidates, 1, 'B'],
            'best of two copies' => [['101101', '000101'], $candidates, 1, 'C'],
            'too many errors' => [['101101'], $candidates, 1, null],
        ];
    }
}
