<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Spec;

use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Spec\CodewordBlocks\CodewordBlocksFactory;
use Guillaumetissier\QrCode\Spec\CodewordBlocks\ErrorCorrectionCodePerBlockInterface;
use Guillaumetissier\QrCode\Spec\NonDataPositions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NonDataPositionsTest extends TestCase
{
    /**
     * The modules that do not belong to function patterns nor to format or version information hold the codewords
     * and the remainder bits (ISO/IEC 18004:2015 Table 1).
     */
    #[DataProvider('dataForVersion')]
    public function testForVersion(Version $version, int $expectedRemainderBits): void
    {
        $numCodewords = 0;
        $blocks = CodewordBlocksFactory::create()
            ->getCodewordBlocks($version)
            ->withErrorCorrectionLevel(ErrorCorrectionLevel::LOW)
            ->getBlocks();
        foreach ($blocks as [$numBlocks, $block]) {
            $this->assertInstanceOf(ErrorCorrectionCodePerBlockInterface::class, $block);
            $numCodewords += $numBlocks * $block->totalNumCodewords();
        }

        $numDataModules = $version->size() ** 2 - NonDataPositions::forVersion($version)->count();

        $this->assertSame(8 * $numCodewords + $expectedRemainderBits, $numDataModules);
    }

    /**
     * @return array<string, array{Version, int}>
     */
    public static function dataForVersion(): array
    {
        $cases = [];
        foreach (Version::all() as $version) {
            $remainderBits = match (true) {
                $version->value === 1 => 0,
                $version->value <= 6 => 7,
                $version->value <= 13 => 0,
                $version->value <= 20 => 3,
                $version->value <= 27 => 4,
                $version->value <= 34 => 3,
                default => 0,
            };
            $cases["V{$version->value}"] = [$version, $remainderBits];
        }

        return $cases;
    }

    /**
     * @param list<array{int, int}> $nonData
     * @param list<array{int, int}> $data
     */
    #[DataProvider('dataIsAFunctionPatternPosition')]
    public function testIsAFunctionPatternPosition(Version $version, array $nonData, array $data): void
    {
        $nonDataPositions = NonDataPositions::forVersion($version);

        foreach ($nonData as [$col, $row]) {
            $this->assertTrue($nonDataPositions->isAFunctionPatternPosition(Position::fromTopLeft($col, $row)));
        }
        foreach ($data as [$col, $row]) {
            $this->assertFalse($nonDataPositions->isAFunctionPatternPosition(Position::fromTopLeft($col, $row)));
        }
    }

    /**
     * @return array<string, array{Version, list<array{int, int}>, list<array{int, int}>}>
     */
    public static function dataIsAFunctionPatternPosition(): array
    {
        return [
            'V1' => [
                Version::V01,
                // finder patterns and separators, timing patterns, format information, dark module
                [[0, 0], [7, 7], [13, 0], [20, 7], [0, 13], [7, 20], [10, 6], [6, 10], [8, 8], [8, 13]],
                [[9, 9], [20, 20], [9, 0], [0, 9], [12, 12]],
            ],
            'V7' => [
                Version::V07,
                // alignment pattern around (22, 22) and (6, 22) and (22, 6), version information
                [[20, 20], [24, 24], [4, 20], [20, 4], [34, 0], [36, 5], [0, 34], [5, 36]],
                [[25, 25], [19, 19], [31, 0], [0, 31], [44, 44]],
            ],
        ];
    }
}
