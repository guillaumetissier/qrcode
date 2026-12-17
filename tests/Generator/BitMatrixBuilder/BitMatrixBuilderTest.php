<?php

namespace Guillaumetissier\QrCode\Tests\Generator\BitMatrixBuilder;

use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\BitMatrixBuilder;
use Guillaumetissier\QrCode\Generator\Encoder\Encoder;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BitMatrixBuilderTest extends TestCase
{
    #[DataProvider('dataBuild')]
    public function testBuild(string $data, ErrorCorrectionLevel $errorCorrectionLevel, int $expectedVersion): void
    {
        $encoder = Encoder::create()
            ->withErrorCorrectionLevel($errorCorrectionLevel)
            ->withData($data);
        $encodedData = $encoder->encode();
        $version = $encoder->version();
        $size = $version->size();

        $matrix = BitMatrixBuilder::create()
            ->withErrorCorrectionLevel($errorCorrectionLevel)
            ->withVersion($version)
            ->withData($encodedData)
            ->build();

        $this->assertSame($expectedVersion, $version->value);

        // ISO/IEC 18004:2015 §7.9.1: the dark module is always dark, in column 8, row size-8
        $this->assertSame(1, $matrix->value($size - 8, 8));

        // every module of the symbol is set
        for ($row = 0; $row < $size; $row++) {
            for ($col = 0; $col < $size; $col++) {
                $this->assertNotNull($matrix->value($row, $col), "module (row $row, col $col) is not set");
            }
        }
    }

    /**
     * @return array<string, array{string, ErrorCorrectionLevel, int}>
     */
    public static function dataBuild(): array
    {
        return [
            'version 1' => ['HELLO WORLD', ErrorCorrectionLevel::MEDIUM, 1],
            'version 9' => [str_repeat('a', 200), ErrorCorrectionLevel::LOW, 9],
            'version 14' => [str_repeat('x', 250), ErrorCorrectionLevel::QUARTILE, 14],
            'version 27' => [str_repeat('7', 1500), ErrorCorrectionLevel::HIGH, 27],
            'version 40' => [str_repeat('a', 2900), ErrorCorrectionLevel::LOW, 40],
        ];
    }
}
