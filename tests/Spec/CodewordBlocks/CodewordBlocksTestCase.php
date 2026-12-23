<?php

namespace Guillaumetissier\QrCode\Tests\Spec\CodewordBlocks;

use Guillaumetissier\QrCode\Spec\CodewordBlocks\AbstractCodewordBlocks;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Tests\Logger\LoggerTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class CodewordBlocksTestCase extends LoggerTestCase
{
    protected AbstractCodewordBlocks $codewordBlocks;

    protected static int $TotalNumberOfCodewords = 0;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [];

    /**
     * @var array<ErrorCorrectionLevel>
     */
    protected static array $ErrorCorrectionLevels = [
        ErrorCorrectionLevel::LOW,
        ErrorCorrectionLevel::MEDIUM,
        ErrorCorrectionLevel::QUARTILE,
        ErrorCorrectionLevel::HIGH,
    ];

    #[DataProvider('dataTotalNumCodewords')]
    public function testTotalNumCodewords(ErrorCorrectionLevel $ecLevel, int $expectedNumCodewords): void
    {
        $total = 0;
        foreach ($this->codewordBlocks->setErrorCorrectionLevel($ecLevel)->getBlocks() as $numBlock) {
            [$num, $block] = $numBlock;
            $total += $num * $block->totalNumCodewords();
        }

        $this->assertEquals($expectedNumCodewords, $total);
    }

    public static function dataTotalNumCodewords(): \Generator
    {
        foreach (static::$ErrorCorrectionLevels as $errorCorrectionLevel) {
            yield [$errorCorrectionLevel, static::$TotalNumberOfCodewords];
        }
    }

    #[DataProvider('dataNumDataCodewords')]
    public function testNumDataCodewords(ErrorCorrectionLevel $ecLevel, int $expectedNumCodewords): void
    {
        $numDataCodewords = 0;
        foreach ($this->codewordBlocks->setErrorCorrectionLevel($ecLevel)->getBlocks() as $numBlock) {
            [$num, $block] = $numBlock;
            $numDataCodewords += $num * $block->numDataCodewords();
        }

        $this->assertEquals($expectedNumCodewords, $numDataCodewords);
    }

    public static function dataNumDataCodewords(): \Generator
    {
        foreach (static::$ErrorCorrectionLevels as $errorCorrectionLevel) {
            yield [$errorCorrectionLevel, static::$TotalNumberOfDataCodewords[$errorCorrectionLevel->value]];
        }
    }

    #[DataProvider('dataNumEcCodewords')]
    public function testNumEcCodewords(ErrorCorrectionLevel $ecLevel, int $expectedNumCodewords): void
    {
        $numEcCodewords = 0;
        foreach ($this->codewordBlocks->setErrorCorrectionLevel($ecLevel)->getBlocks() as $numBlock) {
            [$num, $block] = $numBlock;
            $numEcCodewords += $num * $block->numErrorCorrectionCodewords();
        }

        $this->assertEquals($expectedNumCodewords, $numEcCodewords);
    }

    public static function dataNumEcCodewords(): \Generator
    {
        foreach (static::$ErrorCorrectionLevels as $errorCorrectionLevel) {
            yield [$errorCorrectionLevel, static::$TotalNumberOfErrorCorrectionCodewords[$errorCorrectionLevel->value]];
        }
    }
}
