<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixBuilder\InfoModules;

use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\InfoModulePlacerFactoryInterface;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\InfoModules\Placer\InfoModulePlacer;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\InfoModules\Placer\InfoModulePlacerInterface;
use Guillaumetissier\QrCode\Spec\InfoModulePositions\InfoModulePositionFactory;
use Guillaumetissier\QrCode\Spec\InfoModulePositions\InfoModulePositionFactoryInterface;
use Guillaumetissier\QrCode\Enums\InformationModule;
use Guillaumetissier\QrCode\Enums\Version;

final class InfoModulePlacerFactory implements InfoModulePlacerFactoryInterface
{
    public static function create(): self
    {
        return new self(InfoModulePositionFactory::create());
    }

    private function __construct(private readonly InfoModulePositionFactoryInterface $infoModulePositionFactory)
    {
    }

    private function __clone()
    {
    }

    public function createInfoModulePlacer(
        InformationModule $informationModule,
        Version $version
    ): ?InfoModulePlacerInterface {
        $positions = $this->infoModulePositionFactory->createInfoModulePositions($informationModule, $version);
        if ($positions === null) {
            return null;
        }

        return match ($informationModule) {
            InformationModule::BOTTOM_LEFT_VERSION_INFO,
            InformationModule::TOP_RIGHT_VERSION_INFO,
            InformationModule::HORIZONTAL_FORMAT_INFO,
            InformationModule::VERTICAL_FORMAT_INFO,
            InformationModule::DARK_MODULE => new InfoModulePlacer($positions),
        };
    }
}
