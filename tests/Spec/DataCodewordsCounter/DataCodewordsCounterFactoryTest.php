<?php

namespace Guillaumetissier\QrCode\Tests\Spec\DataCodewordsCounter;

use Guillaumetissier\QrCode\Spec\DataCodewordsCounter\DataCodewordsCounterFactory;
use Guillaumetissier\QrCode\Spec\DataCodewordsCounter\EclHighDataCodewordsCounter;
use Guillaumetissier\QrCode\Spec\DataCodewordsCounter\EclLowDataCodewordsCounter;
use Guillaumetissier\QrCode\Spec\DataCodewordsCounter\EclMediumDataCodewordsCounter;
use Guillaumetissier\QrCode\Spec\DataCodewordsCounter\EclQuartileDataCodewordsCounter;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DataCodewordsCounterFactoryTest extends TestCase
{
    private DataCodewordsCounterFactory $factory;

    public function setUp(): void
    {
        $this->factory = DataCodewordsCounterFactory::create();
    }

    /**
     * @param ErrorCorrectionLevel $errorCorrectionLevel
     * @param class-string $expectedClass
     * @return void
     */
    #[DataProvider('dataGetDataCodewordsCounter')]
    public function testGetDataCodewordsCounter(ErrorCorrectionLevel $errorCorrectionLevel, string $expectedClass): void
    {
        $this->assertInstanceOf($expectedClass, $this->factory->getDataCodewordsCounter($errorCorrectionLevel));
    }

    public static function dataGetDataCodewordsCounter(): \Generator
    {
        yield [ErrorCorrectionLevel::LOW, EclLowDataCodewordsCounter::class];
        yield [ErrorCorrectionLevel::MEDIUM, EclMediumDataCodewordsCounter::class];
        yield [ErrorCorrectionLevel::QUARTILE, EclQuartileDataCodewordsCounter::class];
        yield [ErrorCorrectionLevel::HIGH, EclHighDataCodewordsCounter::class];
    }
}
