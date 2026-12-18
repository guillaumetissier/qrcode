<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Generator;

use Guillaumetissier\QrCode\Spec\DataCodewordPositions\DataCodewordPositions;
use Guillaumetissier\QrCode\Spec\DataCodewordPositions\DataCodewordPositionsInterface;
use Guillaumetissier\QrCode\Spec\InfoBuilder\FormatInfoBuilder;
use Guillaumetissier\QrCode\Spec\InfoBuilder\FormatInfoBuilderInterface;
use Guillaumetissier\QrCode\Spec\InfoBuilder\VersionInfoBuilder;
use Guillaumetissier\QrCode\Spec\InfoBuilder\VersionInfoBuilderInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * The classes moved to Spec/ in 1.2.0 can still be used under their former name until 2.0.0.
 */
class DeprecatedAliasesTest extends TestCase
{
    #[DataProvider('dataDeprecatedAlias')]
    public function testDeprecatedAlias(string $formerName, string $newName): void
    {
        $this->assertTrue(class_exists($formerName) || interface_exists($formerName));
        $this->assertSame($newName, (new ReflectionClass($formerName))->getName());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function dataDeprecatedAlias(): array
    {
        $generator = 'Guillaumetissier\\QrCode\\Generator\\BitMatrixBuilder\\';

        return [
            'DataCodewordPositions' => [
                $generator . 'DataCodewordPlacer\\DataCodewordPositions',
                DataCodewordPositions::class,
            ],
            'DataCodewordPositionsInterface' => [
                $generator . 'DataCodewordPlacer\\DataCodewordPositionsInterface',
                DataCodewordPositionsInterface::class,
            ],
            'FormatInfoBuilder' => [$generator . 'InfoModules\\Builder\\FormatInfoBuilder', FormatInfoBuilder::class],
            'VersionInfoBuilder' => [
                $generator . 'InfoModules\\Builder\\VersionInfoBuilder',
                VersionInfoBuilder::class,
            ],
            'FormatInfoBuilderInterface' => [
                $generator . 'FormatInfoBuilderInterface',
                FormatInfoBuilderInterface::class,
            ],
            'VersionInfoBuilderInterface' => [
                $generator . 'VersionInfoBuilderInterface',
                VersionInfoBuilderInterface::class,
            ],
        ];
    }
}
