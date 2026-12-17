<?php

namespace Guillaumetissier\QrCode\Tests\Spec\FunctionPatternPositions;

use Guillaumetissier\QrCode\Spec\FunctionPatternPositions as P;
use Guillaumetissier\QrCode\Enums\FunctionPatternType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FactoryTest extends TestCase
{
    private P\PatternPositionsFactory $factory;

    public function setUp(): void
    {
        $this->factory = P\PatternPositionsFactory::create();
    }

    /**
     * @param FunctionPatternType $patternType
     * @param class-string $expectedPlacer
     * @return void
     */
    #[DataProvider('dataCreatePatternPositions')]
    public function testCreatePatternPositions(FunctionPatternType $patternType, string $expectedPlacer): void
    {
        $this->assertInstanceOf($expectedPlacer, $this->factory->createPatternPositions($patternType));
    }

    public static function dataCreatePatternPositions(): \Generator
    {
        yield [FunctionPatternType::ALIGNMENT_PATTERNS, P\AlignmentPatternCenterPositions::class];
        yield [FunctionPatternType::POSITION_DETECTION_PATTERNS, P\FinderPatternCenterPositions::class];
        yield [FunctionPatternType::HORIZONTAL_TIMING_PATTERNS, P\HorizontalTimingPatternPositions::class];
        yield [FunctionPatternType::VERTICAL_TIMING_PATTERNS, P\VerticalTimingPatternPositions::class];
    }
}
