<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\Decoder\DataDecoder;

use Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder\DataDecoder;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\DecodingException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DataDecoderTest extends TestCase
{
    #[DataProvider('dataDecode')]
    public function testDecode(string $bits, Version $version, string $expected): void
    {
        $this->assertSame($expected, DataDecoder::create()->decode(self::toCodewords($bits), $version));
    }

    /**
     * @return array<string, array{string, Version, string}>
     */
    public static function dataDecode(): array
    {
        return [
            // ISO/IEC 18004:2015 §7.4.4 example: mode, count 8, 012 345 67, terminator
            'numeric' => ['0001 0000001000 0000001100 0101011001 1000011 0000', Version::V01, '01234567'],
            // ISO/IEC 18004:2015 §7.4.5 example: mode, count 5, AC -4 2, terminator
            'alphanumeric' => ['0010 000000101 00111001110 11100111001 000010 0000', Version::V01, 'AC-42'],
            'byte' => ['0100 00000010 01101000 01101001 0000', Version::V01, 'hi'],
            'byte, 16 bits count from version 10' => ['0100 0000000000000001 01111010 0000', Version::V10, 'z'],
            'numeric, 14 bits count from version 27' => ['0001 00000000000001 0111 0000', Version::V27, '7'],
            'two segments' => ['0001 0000000011 0001111011 0010 000000010 00111001110 0000', Version::V01, '123AC'],
            'padding after the terminator is ignored' => [
                '0100 00000001 01111010 0000 11101100 00010001 11101100',
                Version::V01,
                'z',
            ],
            'no terminator: the data end with the last segment' => ['0100 00000001 01111010', Version::V01, 'z'],
            'ECI 26: UTF-8' => ['0111 00011010 0100 00000010 11000011 10101001 0000', Version::V01, 'é'],
            'ECI 3: ISO/IEC 8859-1' => ['0111 00000011 0100 00000001 11101001 0000', Version::V01, 'é'],
            'no ECI, not UTF-8: ISO/IEC 8859-1' => ['0100 00000001 11101001 0000', Version::V01, 'é'],
            'no ECI, valid UTF-8: kept as UTF-8' => ['0100 00000010 11000011 10101001 0000', Version::V01, 'é'],
            'UTF-8 character split between two byte segments' => [
                '0111 00011010 0100 00000001 11000011 0100 00000001 10101001 0000',
                Version::V01,
                'é',
            ],
            'ECI designator on 2 bytes' => ['0111 10 00000000011010 0100 00000001 01111010 0000', Version::V01, 'z'],
        ];
    }

    #[DataProvider('dataDecodeFailure')]
    public function testDecodeFailure(string $bits): void
    {
        $this->expectException(DecodingException::class);
        DataDecoder::create()->decode(self::toCodewords($bits), Version::V01);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function dataDecodeFailure(): array
    {
        return [
            'Kanji mode' => ['1000 00000001 0000000000000'],
            'structured append' => ['0011 0000 0000 00000000'],
            'invalid mode indicator' => ['1111 0000'],
            'fewer characters than announced' => ['0100 00000011 01111010 0000'],
            'invalid numeric group' => ['0001 0000000011 1111101000'],
            'invalid alphanumeric pair' => ['0010 000000010 11111101001'],
            'unsupported ECI' => ['0111 00010100 0100 00000001 01111010 0000'],
            'invalid ECI designator' => ['0111 111 00000'],
        ];
    }

    /**
     * @return list<int> the bits, without spaces, completed with zeros to whole codewords
     */
    private static function toCodewords(string $bits): array
    {
        $bits = str_replace(' ', '', $bits);
        $bits = str_pad($bits, (int) ceil(strlen($bits) / 8) * 8, '0');

        return array_map(fn(string $codeword): int => (int) bindec($codeword), str_split($bits, 8));
    }
}
