<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\Decoder\DataDecoder;

use Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder\BitReader;
use Guillaumetissier\QrCode\Exception\DecodingException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BitReaderTest extends TestCase
{
    /**
     * @param list<int> $lengths
     * @param list<int> $expected
     */
    #[DataProvider('dataReadInt')]
    public function testReadInt(string $bits, array $lengths, array $expected, int $expectedRemaining): void
    {
        $reader = new BitReader($bits);
        $values = array_map(fn(int $length): int => $reader->readInt($length), $lengths);

        $this->assertSame($expected, $values);
        $this->assertSame($expectedRemaining, $reader->remaining());
    }

    /**
     * @return array<string, array{string, list<int>, list<int>, int}>
     */
    public static function dataReadInt(): array
    {
        return [
            'whole stream' => ['0001101', [4, 3], [1, 5], 0],
            'part of the stream' => ['111100001', [4, 4], [15, 0], 1],
            'zero bits' => ['1', [0], [0], 1],
        ];
    }

    #[DataProvider('dataReadTooManyBits')]
    public function testReadTooManyBits(string $bits, int $length): void
    {
        $this->expectException(DecodingException::class);
        (new BitReader($bits))->readBits($length);
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function dataReadTooManyBits(): array
    {
        return [
            'empty stream' => ['', 1],
            'one bit missing' => ['0101', 5],
        ];
    }
}
