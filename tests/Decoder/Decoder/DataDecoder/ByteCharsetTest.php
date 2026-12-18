<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\Decoder\DataDecoder;

use Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder\ByteCharset;
use Guillaumetissier\QrCode\Exception\DecodingException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ByteCharsetTest extends TestCase
{
    #[DataProvider('dataToUtf8')]
    public function testToUtf8(string $bytes, ?int $eci, string $expected): void
    {
        $this->assertSame($expected, ByteCharset::toUtf8($bytes, $eci));
    }

    /**
     * @return array<string, array{string, int|null, string}>
     */
    public static function dataToUtf8(): array
    {
        return [
            'ASCII without ECI' => ['abc', null, 'abc'],
            'valid UTF-8 without ECI' => ["\xC3\xA9\xE2\x82\xAC", null, 'é€'],
            'ISO/IEC 8859-1 without ECI' => ["caf\xE9", null, 'café'],
            'ECI 1: ISO/IEC 8859-1' => ["\xFF", 1, 'ÿ'],
            'ECI 3: ISO/IEC 8859-1, even if it looks like UTF-8' => ["\xC3\xA9", 3, 'Ã©'],
            'ECI 26: UTF-8' => ["\xE6\x97\xA5", 26, '日'],
            'ECI 27: US-ASCII' => ['abc', 27, 'abc'],
            'empty' => ['', 20, ''],
        ];
    }

    public function testToUtf8UnsupportedEci(): void
    {
        $this->expectException(DecodingException::class);
        ByteCharset::toUtf8("\x82\xA0", 20);
    }
}
