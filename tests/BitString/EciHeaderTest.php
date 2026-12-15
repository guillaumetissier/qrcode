<?php

namespace Guillaumetissier\QrCode\Tests\BitString;

use Guillaumetissier\QrCode\BitString\EciHeader;
use Guillaumetissier\QrCode\Enums\Mode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EciHeaderTest extends TestCase
{
    #[DataProvider('dataIsRequired')]
    public function testIsRequired(Mode $mode, string $data, bool $expected): void
    {
        $this->assertSame($expected, EciHeader::create()->isRequired($mode, $data));
    }

    /**
     * @return array<string, array{Mode, string, bool}>
     */
    public static function dataIsRequired(): array
    {
        return [
            'ASCII data in byte mode' => [Mode::BYTE, 'https://example.com/?a=1', false],
            'accented letter in byte mode' => [Mode::BYTE, 'café', true],
            'euro sign in byte mode' => [Mode::BYTE, '10 €', true],
            'emoji in byte mode' => [Mode::BYTE, 'ok 👍', true],
            'empty data' => [Mode::BYTE, '', false],
            'numeric mode' => [Mode::NUMERIC, '0123', false],
            'alphanumeric mode' => [Mode::ALPHANUMERIC, 'HELLO WORLD', false],
        ];
    }

    /**
     * ISO/IEC 18004:2015 §7.4.2: ECI mode indicator 0111, then the ECI designator of assignment 26 (UTF-8)
     * on 8 bits.
     */
    #[DataProvider('dataBitString')]
    public function testBitString(string $expected): void
    {
        $this->assertSame($expected, EciHeader::create()->bitString()->toString());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function dataBitString(): array
    {
        return ['UTF-8' => ['0111' . '00011010']];
    }
}
