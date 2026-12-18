<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\InformationModule;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\BitMatrixBuilder;
use Guillaumetissier\QrCode\Generator\Encoder\Encoder;
use Guillaumetissier\QrCode\QrCodeDecoder;
use Guillaumetissier\QrCode\Spec\InfoModulePositions\InfoModulePositionFactory;
use Guillaumetissier\QrCode\Spec\NonDataPositions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QrCodeDecoderTest extends TestCase
{
    /**
     * A QR code made by the generator is decoded into the same text.
     */
    #[DataProvider('dataDecode')]
    public function testDecode(string $text, ErrorCorrectionLevel $errorCorrectionLevel, int $expectedVersion): void
    {
        $decoded = QrCodeDecoder::create()
            ->withBitMatrix(self::generate($text, $errorCorrectionLevel))
            ->decode();

        $this->assertSame($text, $decoded->text());
        $this->assertSame($expectedVersion, $decoded->version()->value);
        $this->assertSame($errorCorrectionLevel, $decoded->errorCorrectionLevel());
        $this->assertSame(0, $decoded->numCorrectedCodewords());
    }

    /**
     * @return array<string, array{string, ErrorCorrectionLevel, int}>
     */
    public static function dataDecode(): array
    {
        return [
            'alphanumeric, version 1' => ['HELLO WORLD', ErrorCorrectionLevel::MEDIUM, 1],
            'numeric' => ['01234567', ErrorCorrectionLevel::LOW, 1],
            'byte, URL' => ['https://github.com/guillaumetissier/qrcode', ErrorCorrectionLevel::QUARTILE, 4],
            'byte, UTF-8 with an ECI header' => ['Grüße é€ 日本', ErrorCorrectionLevel::HIGH, 3],
            'version 7 and more: version information' => [str_repeat('7', 300), ErrorCorrectionLevel::HIGH, 11],
            'several blocks of two sizes' => [str_repeat('Lorem ipsum ', 20), ErrorCorrectionLevel::QUARTILE, 13],
            'version 27 and more: longer character count' => [
                str_repeat('0123456789', 300),
                ErrorCorrectionLevel::MEDIUM,
                29,
            ],
        ];
    }

    /**
     * Damaged modules are corrected by the error correction.
     */
    #[DataProvider('dataDecodeDamagedSymbol')]
    public function testDecodeDamagedSymbol(int $numFlippedModules, int $seed): void
    {
        $text = 'https://github.com/guillaumetissier/qrcode';
        $matrix = self::generate($text, ErrorCorrectionLevel::HIGH);
        self::flipDataModules($matrix, $numFlippedModules, $seed);

        $decoded = QrCodeDecoder::create()->withBitMatrix($matrix)->decode();

        $this->assertSame($text, $decoded->text());
        $this->assertGreaterThan(0, $decoded->numCorrectedCodewords());
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function dataDecodeDamagedSymbol(): array
    {
        return [
            '1 module' => [1, 1],
            '10 modules' => [10, 2],
            '30 modules' => [30, 3],
        ];
    }

    /**
     * The format information is read even with errors, or from one copy only.
     *
     * @param list<int> $flippedHorizontalBits indexes of the bits flipped in the horizontal copy
     * @param list<int> $flippedVerticalBits indexes of the bits flipped in the vertical copy
     */
    #[DataProvider('dataDecodeDamagedFormatInfo')]
    public function testDecodeDamagedFormatInfo(array $flippedHorizontalBits, array $flippedVerticalBits): void
    {
        $matrix = self::generate('HELLO WORLD', ErrorCorrectionLevel::QUARTILE);
        self::flipInfoBits($matrix, InformationModule::HORIZONTAL_FORMAT_INFO, Version::V01, $flippedHorizontalBits);
        self::flipInfoBits($matrix, InformationModule::VERTICAL_FORMAT_INFO, Version::V01, $flippedVerticalBits);

        $decoded = QrCodeDecoder::create()->withBitMatrix($matrix)->decode();

        $this->assertSame('HELLO WORLD', $decoded->text());
        $this->assertSame(ErrorCorrectionLevel::QUARTILE, $decoded->errorCorrectionLevel());
    }

    /**
     * @return array<string, array{list<int>, list<int>}>
     */
    public static function dataDecodeDamagedFormatInfo(): array
    {
        return [
            '3 errors in each copy' => [[0, 7, 14], [1, 8, 13]],
            // two valid format informations differ by 7 bits at least: with 6 errors, the damaged copy cannot be
            // mistaken for another valid one, and the intact copy gives the format information
            '6 errors in the horizontal copy' => [range(0, 5), []],
            '6 errors in the vertical copy' => [[], range(9, 14)],
        ];
    }

    /**
     * The version information is read even with errors, or from one copy only.
     *
     * @param list<int> $flippedTopRightBits
     * @param list<int> $flippedBottomLeftBits
     */
    #[DataProvider('dataDecodeDamagedVersionInfo')]
    public function testDecodeDamagedVersionInfo(array $flippedTopRightBits, array $flippedBottomLeftBits): void
    {
        $text = str_repeat('7', 300);
        $matrix = self::generate($text, ErrorCorrectionLevel::HIGH);
        self::flipInfoBits($matrix, InformationModule::TOP_RIGHT_VERSION_INFO, Version::V11, $flippedTopRightBits);
        self::flipInfoBits($matrix, InformationModule::BOTTOM_LEFT_VERSION_INFO, Version::V11, $flippedBottomLeftBits);

        $decoded = QrCodeDecoder::create()->withBitMatrix($matrix)->decode();

        $this->assertSame($text, $decoded->text());
        $this->assertSame(Version::V11, $decoded->version());
    }

    /**
     * @return array<string, array{list<int>, list<int>}>
     */
    public static function dataDecodeDamagedVersionInfo(): array
    {
        return [
            '3 errors in each copy' => [[0, 9, 17], [2, 5, 11]],
            'top right copy destroyed' => [range(0, 17), []],
            'both copies destroyed: version from the size' => [range(0, 17), range(0, 17)],
        ];
    }

    #[DataProvider('dataDecodeFailure')]
    public function testDecodeFailure(BitMatrix $matrix): void
    {
        $this->expectException(DecodingException::class);
        QrCodeDecoder::create()->withBitMatrix($matrix)->decode();
    }

    /**
     * @return array<string, array{BitMatrix}>
     */
    public static function dataDecodeFailure(): array
    {
        $tooManyErrors = self::generate('HELLO WORLD', ErrorCorrectionLevel::LOW);
        self::flipDataModules($tooManyErrors, 100, 4);

        $unreadableFormatInfo = self::generate('HELLO WORLD', ErrorCorrectionLevel::LOW);
        self::flipInfoBits($unreadableFormatInfo, InformationModule::HORIZONTAL_FORMAT_INFO, Version::V01, range(0, 7));
        self::flipInfoBits($unreadableFormatInfo, InformationModule::VERTICAL_FORMAT_INFO, Version::V01, range(0, 7));

        return [
            'size that is not a QR code size' => [BitMatrix::zeros(22)],
            'too small' => [BitMatrix::zeros(17)],
            'too many errors' => [$tooManyErrors],
            'format information too damaged' => [$unreadableFormatInfo],
        ];
    }

    public function testDecodeWithoutMatrix(): void
    {
        $this->expectException(MissingInfoException::class);
        QrCodeDecoder::create()->decode();
    }

    private static function generate(string $text, ErrorCorrectionLevel $errorCorrectionLevel): BitMatrix
    {
        $encoder = Encoder::create()->withErrorCorrectionLevel($errorCorrectionLevel)->withData($text);
        $data = $encoder->encode();

        return BitMatrixBuilder::create()
            ->withErrorCorrectionLevel($errorCorrectionLevel)
            ->withVersion($encoder->version())
            ->withData($data)
            ->build();
    }

    private static function flipDataModules(BitMatrix $matrix, int $numModules, int $seed): void
    {
        $version = Version::from(intdiv($matrix->size() - 21, 4) + 1);
        $nonDataPositions = NonDataPositions::forVersion($version);
        $dataPositions = [];
        for ($row = 0; $row < $matrix->size(); $row++) {
            for ($col = 0; $col < $matrix->size(); $col++) {
                $position = Position::fromTopLeft($col, $row);
                if (!$nonDataPositions->isAFunctionPatternPosition($position)) {
                    $dataPositions[] = $position;
                }
            }
        }

        mt_srand($seed);
        for ($i = 0; $i < $numModules; $i++) {
            $position = $dataPositions[mt_rand(0, count($dataPositions) - 1)];
            $matrix->setValue($position, 1 - (int) $matrix->value($position->row(), $position->col()));
        }
    }

    /**
     * @param list<int> $bitIndexes
     */
    private static function flipInfoBits(
        BitMatrix $matrix,
        InformationModule $infoModule,
        Version $version,
        array $bitIndexes
    ): void {
        $positions = InfoModulePositionFactory::create()->createInfoModulePositions($infoModule, $version);
        foreach ($positions?->positions() ?? [] as $index => $position) {
            if (in_array($index, $bitIndexes, true)) {
                $matrix->setValue($position, 1 - (int) $matrix->value($position->row(), $position->col()));
            }
        }
    }
}
