<?php

namespace Guillaumetissier\QrCode\Tests\Generator\Encoder;

use Guillaumetissier\QrCode\Generator\Encoder\Encoder;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\Version;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EncoderTest extends TestCase
{
    /**
     * Versions 1 and 2 at level L have a single block: the encoded data start with the data codewords.
     */
    #[DataProvider('dataEncode')]
    public function testEncode(string $data, Version $expectedVersion, string $expectedStart): void
    {
        $encoder = Encoder::create()
            ->withErrorCorrectionLevel(ErrorCorrectionLevel::LOW)
            ->withData($data);
        $encoded = $encoder->encode()->toString();

        $this->assertSame($expectedVersion, $encoder->version());
        $this->assertSame($expectedStart, substr($encoded, 0, strlen($expectedStart)));
    }

    /**
     * Version 1-L has 19 data codewords (152 bits); byte mode: mode indicator 0100, 8-bit character count.
     *
     * @return array<string, array{string, Version, string}>
     */
    public static function dataEncode(): array
    {
        $eciUtf8 = '0111' . '00011010';

        return [
            'ASCII data have no ECI header' => [
                'hi!',
                Version::V01,
                '0100' . '00000011' . '01101000' . '01101001' . '00100001',
            ],
            'non-ASCII data start with the UTF-8 ECI header' => [
                'é',
                Version::V01,
                $eciUtf8 . '0100' . '00000010' . '11000011' . '10101001',
            ],
            // 12 + 4 + 8 + 16 x 8 = 152 bits: fits exactly in version 1
            '16 bytes with the ECI header fit in version 1' => [
                str_repeat('é', 8),
                Version::V01,
                $eciUtf8 . '0100' . '00010000',
            ],
            // 12 + 4 + 8 + 17 x 8 = 160 bits > 152 bits, although 17 bytes fit in version 1 without ECI header
            '17 bytes with the ECI header need version 2' => [
                str_repeat('é', 8) . 'a',
                Version::V02,
                $eciUtf8 . '0100' . '00010001',
            ],
            '17 ASCII bytes fit in version 1' => [
                str_repeat('a', 17),
                Version::V01,
                '0100' . '00010001',
            ],
        ];
    }
}
