<?php

namespace Guillaumetissier\QrCode\Tests\Generator\Encoder\DataEncoder\ModeEncoder;

use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Guillaumetissier\QrCode\Generator\Encoder\DataEncoder\ModeEncoder\ModeEncoderInterface;

class BaseEncoderTestCase extends TestCase
{
    protected ModeEncoderInterface $encoder;

    #[DataProvider('provideDataToEncode')]
    public function testEncode(string $data, string $expectedEncodedData): void
    {
        $this->assertEquals(
            str_replace([' ', '\t', PHP_EOL], '', $expectedEncodedData),
            $this->encoder->withData($data)->encode()->toString()
        );
    }

    /**
     * @return array<array{string, string}>
     * @throws Exception
     */
    public static function provideDataToEncode(): array
    {
        throw new Exception('Should not be used');
    }
}
