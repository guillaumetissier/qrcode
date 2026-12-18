<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Spec;

use Guillaumetissier\QrCode\Spec\AlphanumericCharset;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AlphanumericCharsetTest extends TestCase
{
    #[DataProvider('dataValueOf')]
    public function testValueOf(string $character, ?int $expected): void
    {
        $this->assertSame($expected, AlphanumericCharset::valueOf($character));
    }

    /**
     * @return array<string, array{string, int|null}>
     */
    public static function dataValueOf(): array
    {
        return [
            'digit 0' => ['0', 0],
            'letter A' => ['A', 10],
            'letter Z' => ['Z', 35],
            'space' => [' ', 36],
            'colon' => [':', 44],
            'lowercase' => ['a', null],
            'two characters' => ['AB', null],
            'empty' => ['', null],
        ];
    }

    #[DataProvider('dataCharacterOf')]
    public function testCharacterOf(int $value, ?string $expected): void
    {
        $this->assertSame($expected, AlphanumericCharset::characterOf($value));
    }

    /**
     * @return array<string, array{int, string|null}>
     */
    public static function dataCharacterOf(): array
    {
        return [
            'value 0' => [0, '0'],
            'value 10' => [10, 'A'],
            'value 44' => [44, ':'],
            'value 45' => [45, null],
            'value -1' => [-1, null],
        ];
    }
}
