<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixBuilder;

use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\BitMatrixCreator\BitMatrixCreator;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\BitMatrixMasker\BitMatrixMasker;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\DataCodewordPlacer\DataCodewordPlacer;
use Guillaumetissier\QrCode\Spec\NonDataPositions;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\FunctionPatterns\Placer\PatternPlacerFactory;
use Guillaumetissier\QrCode\Spec\InfoBuilder\FormatInfoBuilder;
use Guillaumetissier\QrCode\Spec\InfoBuilder\VersionInfoBuilder;
use Guillaumetissier\QrCode\Spec\DarkModule;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\InfoModules\InfoModulePlacerFactory;
use Guillaumetissier\QrCode\Spec\InfoModulePositions\InfoModulePositionFactory;
use Guillaumetissier\QrCode\Spec\InfoModulePositions\InfoModulePositionFactoryInterface;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilderInterface;
use Guillaumetissier\QrCode\Common\DataBitStringDependentTrait;
use Guillaumetissier\QrCode\Common\ErrorCorrectionLevelDependentTrait;
use Guillaumetissier\QrCode\Common\VersionDependentTrait;
use Guillaumetissier\QrCode\Enums\FunctionPatternType;
use Guillaumetissier\QrCode\Enums\InformationModule;
use Guillaumetissier\QrCode\Enums\Mask;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;
use Guillaumetissier\QrCode\Spec\InfoBuilder\FormatInfoBuilderInterface;
use Guillaumetissier\QrCode\Spec\InfoBuilder\VersionInfoBuilderInterface;

final class BitMatrixBuilder implements BitMatrixBuilderInterface
{
    use ErrorCorrectionLevelDependentTrait;
    use VersionDependentTrait;
    use DataBitStringDependentTrait;

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self(
            BitMatrixCreator::create(),
            PatternPlacerFactory::create(),
            DataCodewordPlacer::create(),
            BitMatrixMasker::create($logger),
            FormatInfoBuilder::create($logger),
            VersionInfoBuilder::create($logger),
            InfoModulePlacerFactory::create(),
            InfoModulePositionFactory::create(),
            $logger
        );
    }

    private function __construct(
        private readonly BitMatrixCreatorInterface $bitMatrixCreator,
        private readonly PatternPlacerFactoryInterface $patternsPlacerFactory,
        private readonly DataCodewordPlacerInterface $codewordsPlacer,
        private readonly BitMatrixMaskerInterface $masker,
        private readonly FormatInfoBuilderInterface $formatInfoBuilder,
        private readonly VersionInfoBuilderInterface $versionInfoBuilder,
        private readonly InfoModulePlacerFactoryInterface $infoModulePlacerFactory,
        private readonly InfoModulePositionFactoryInterface $infoModulePositionFactory,
        private readonly ?IOLoggerInterface $logger = null
    ) {
    }

    private function __clone()
    {
    }

    /**
     * @throws MissingInfoException
     */
    public function build(): BitMatrix
    {
        $data = $this->data();
        $version = $this->version();
        $errorCorrectionLevel = $this->errorCorrectionLevel();

        $this->logger?->notice('------ Creating empty matrix ------', ['class' => self::class]);
        $nonDataPositions = NonDataPositions::empty();
        $matrix = $this->bitMatrixCreator
            ->withVersion($version)
            ->createEmptyMatrix();

        $this->logger?->notice("------ Placing function patterns ------", ['class' => self::class]);
        foreach (FunctionPatternType::all() as $functionPatternType) {
            $this->logger?->info("Placing {$functionPatternType->value}", ['class' => self::class]);
            $this->patternsPlacerFactory
                ->createPatternPlacer($functionPatternType)
                ->withVersion($version)
                ->place($matrix, $nonDataPositions);
        }

        foreach (InformationModule::all() as $infoModule) {
            $infoPositions = $this->infoModulePositionFactory
                ->createInfoModulePositions($infoModule, $version);
            if ($infoPositions !== null) {
                $nonDataPositions->addPositions($infoPositions->positions());
            }
        }

        $this->logger?->notice("------ Placing data codewords ------", ['class' => self::class]);
        $this->codewordsPlacer
            ->withData($data)
            ->place($matrix, $nonDataPositions);

        // The version information and the dark module do not depend on the mask: they are placed before
        // masking, and the format information of each mask is placed before its penalty score is calculated,
        // so that masks are evaluated on the whole symbol (ISO/IEC 18004:2015 §7.8.3).
        $this->logger?->notice("------ Placing version information and dark module ------", ['class' => self::class]);
        $versionInfo = $this->versionInfoBuilder
            ->withVersion($version)
            ->build();

        foreach (InformationModule::all() as $infoModule) {
            $info = match ($infoModule) {
                InformationModule::TOP_RIGHT_VERSION_INFO,
                InformationModule::BOTTOM_LEFT_VERSION_INFO => $versionInfo,
                InformationModule::DARK_MODULE => DarkModule::create()->bitString(),
                InformationModule::HORIZONTAL_FORMAT_INFO,
                InformationModule::VERTICAL_FORMAT_INFO => null,
            };
            $this->placeInfoModule($infoModule, $info, $matrix);
        }

        $this->logger?->notice("------ Masking matrix ------", ['class' => self::class]);
        [, $matrix] = $this->masker
            ->withFunctionPatternPositions($nonDataPositions)
            ->withFormatInfoPlacer(function (Mask $mask, BitMatrix $maskedMatrix) use ($errorCorrectionLevel): void {
                $formatInfo = $this->formatInfoBuilder
                    ->withMask($mask)
                    ->withErrorCorrectionLevel($errorCorrectionLevel)
                    ->build();
                $this->placeInfoModule(InformationModule::HORIZONTAL_FORMAT_INFO, $formatInfo, $maskedMatrix);
                $this->placeInfoModule(InformationModule::VERTICAL_FORMAT_INFO, $formatInfo, $maskedMatrix);
            })
            ->mask($matrix);

        return $matrix;
    }

    /**
     * @throws MissingInfoException
     */
    private function placeInfoModule(InformationModule $infoModule, ?BitStringInterface $info, BitMatrix $matrix): void
    {
        if ($info === null) {
            return;
        }

        $this->logger?->info("Placing {$infoModule->value}", ['class' => self::class]);
        $infoPlacer = $this->infoModulePlacerFactory
            ->createInfoModulePlacer($infoModule, $this->version());

        $infoPlacer?->withData($info)->place($matrix);
    }
}
