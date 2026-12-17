<?php

namespace Guillaumetissier\QrCode\Tests\Generator\BitMatrixBuilder\FunctionPatterns\Placer;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Spec\NonDataPositions;
use Guillaumetissier\QrCode\Spec\FunctionPatternPositions\HorizontalTimingPatternPositions;
use Guillaumetissier\QrCode\Spec\FunctionPatternPositions\PatternPositionsInterface;
use Guillaumetissier\QrCode\Spec\FunctionPatternPositions\VerticalTimingPatternPositions;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\FunctionPatterns\Placer\TimingPatternsPlacer;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TimingPatternsPlacerTest extends TestCase
{
    /**
     * @param PatternPositionsInterface $positions
     * @param string $expectedMatrix
     * @return void
     * @throws MissingInfoException
     */
    #[DataProvider('provideDataToTestPlace')]
    public function testPlace(PatternPositionsInterface $positions, string $expectedMatrix): void
    {
        $version = Version::V02;
        $matrix = BitMatrix::empty($version->size());
        $functionPatternPositions = NonDataPositions::empty();
        $patternsPlacer = new TimingPatternsPlacer($positions);
        $patternsPlacer
            ->withVersion($version)
            ->place($matrix, $functionPatternPositions);

        $this->assertEquals($expectedMatrix, "$matrix");
    }

    public static function provideDataToTestPlace(): \Generator
    {
        yield [
            new HorizontalTimingPatternPositions(),
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '█ █ █ █ █ █ █ █ █ █ █ █ █' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '                         ' . PHP_EOL,
        ];

        yield [
            new VerticalTimingPatternPositions(),
            '      █                  ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '      █                  ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '      █                  ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '      █                  ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '      █                  ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '      █                  ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '      █                  ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '      █                  ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '      █                  ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '      █                  ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '      █                  ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '      █                  ' . PHP_EOL .
            '                         ' . PHP_EOL .
            '      █                  ' . PHP_EOL,
        ];
    }
}
