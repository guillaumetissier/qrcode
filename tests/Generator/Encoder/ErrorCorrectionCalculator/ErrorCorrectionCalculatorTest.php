<?php

namespace Guillaumetissier\QrCode\Tests\Generator\Encoder\ErrorCorrectionCalculator;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\QrCode\Common\Helper\BitStringFormatter;
use Guillaumetissier\QrCode\Generator\Encoder\DataSplitter\DataBlock;
use Guillaumetissier\QrCode\Generator\Encoder\ErrorCorrectionCalculator\ErrorCorrectionCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ErrorCorrectionCalculatorTest extends TestCase
{
    private ErrorCorrectionCalculator $errorCorrectionCalculator;

    protected function setUp(): void
    {
        $this->errorCorrectionCalculator = ErrorCorrectionCalculator::create();
    }

    #[DataProvider('dataCalculateErrorCorrection')]
    public function testCalculateErrorCorrection(string $bitString, int $numEcCodewords, string $expected): void
    {
        $this->assertEquals(
            $expected,
            $this->errorCorrectionCalculator->calculateErrorCorrection(
                new DataBlock(BitString::fromString($bitString), $numEcCodewords)
            )->toString()
        );
    }

    /**
     * Expected values are the remainder of D(x)·x^n divided by g(x) (ISO/IEC 18004:2015 §7.5.2).
     *
     * @return array<string, array{string, int, string}>
     */
    public static function dataCalculateErrorCorrection(): array
    {
        return [
            // "HELLO WORLD", version 1-M: 16 data codewords, 10 EC codewords
            // EC = 196 35 39 119 235 215 231 226 93 23
            'HELLO WORLD 1-M' => [
                BitStringFormatter::normalize(
                    '00100000 01011011 00001011 01111000 11010001 01110010 11011100 01001101' . PHP_EOL .
                    '01000011 01000000 11101100 00010001 11101100 00010001 11101100 00010001'
                ),
                10,
                BitStringFormatter::normalize(
                    '11000100 00100011 00100111 01110111 11101011 11010111 11100111 11100010' . PHP_EOL .
                    '01011101 00010111'
                ),
            ],
            '37 data codewords, 22 EC codewords' => [
                BitStringFormatter::normalize(
                    '01000010 00000110 11110110 01100010 00000100 10110110 00010110 11010110' . PHP_EOL .
                    '10010110 11000110 00010010 11100010 00000100 00010110 11100110 01000010' . PHP_EOL .
                    '00000110 11010111 10010010 00000111 00110110 11110110 11100010 00000110' . PHP_EOL .
                    '10010111 00110010 00000100 10100111 01010110 11000110 10010110 00010110' . PHP_EOL .
                    '11100010 00000110 00010110 11100110 01000010'
                ),
                22,
                BitStringFormatter::normalize(
                    '00010000 11100011 00001011 00111100 00111111 00011011 11000111 00010000' . PHP_EOL .
                    '00001010 00100100 00000101 10010100 10010100 10001000 01010110 10011000' . PHP_EOL .
                    '01011100 10001111 00111001 00011101 01001100 01110101'
                ),
            ],
            // the remainder starts with a zero codeword: it must still be 7 codewords long
            'remainder with leading zero codeword' => [
                BitStringFormatter::normalize(
                    '00010000 00100000 00001100 01010110 01100001 10000000 11101100 00010001' . PHP_EOL .
                    '11101100 00010001 11101100 00010001 11101100 00010001 11101100 00010001' . PHP_EOL .
                    '11101100 00010001 01111111'
                ),
                7,
                BitStringFormatter::normalize(
                    '00000000 11100011 11100011 11100000 01010100 01000000 00000000'
                ),
            ],
            // null data: the remainder is the zero polynomial, i.e. n null codewords
            'null data' => [
                str_repeat('00000000', 16),
                10,
                str_repeat('00000000', 10),
            ],
        ];
    }
}
