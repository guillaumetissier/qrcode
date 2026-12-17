<?php

namespace Guillaumetissier\QrCode\Tests\Spec\DataCodewordsCounter;

use Exception;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Guillaumetissier\QrCode\Spec\DataCodewordsCounter\DataCodewordsCounterInterface;
use Guillaumetissier\QrCode\Spec\DataCodewordsCounter\EclQuartileDataCodewordsCounter;
use Guillaumetissier\QrCode\Enums\Version;

class DataCodewordsCounterTestCase extends TestCase
{
    protected DataCodewordsCounterInterface $counter;

    protected function setUp(): void
    {
        $this->counter = new EclQuartileDataCodewordsCounter();
    }

    #[DataProvider('provideDataToTestCount')]
    public function testCount(Version $version, int $expectedCount): void
    {
        $this->assertEquals($expectedCount, $this->counter->withVersion($version)->count());
    }


    /**
     * @return Generator<array{Version, int}>
     * @throws Exception
     */
    public static function provideDataToTestCount(): Generator
    {
        throw new Exception('Not implemented');
    }
}
