<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\BitMatrixReader\VersionInfoReader;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Decoder\BitMatrixReader\InfoBits;
use Guillaumetissier\QrCode\Decoder\BitMatrixReader\VersionInfoReaderInterface;
use Guillaumetissier\QrCode\Enums\InformationModule;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;
use Guillaumetissier\QrCode\Spec\InfoModulePositions\InfoModulePositionFactory;
use Guillaumetissier\QrCode\Spec\InfoModulePositions\InfoModulePositionFactoryInterface;
use Guillaumetissier\QrCode\Spec\VersionInfo;

/**
 * ISO/IEC 18004:2015 §7.10: from version 7, the version information is a BCH(18,6) code, which corrects up to
 * 3 errors. Both copies are read and the closest of the 34 valid version informations is kept. If both copies are
 * unreadable, the version given by the size of the symbol is kept.
 */
final class VersionInfoReader implements VersionInfoReaderInterface
{
    private const MAX_ERRORS = 3;

    /** @var array<string, Version>|null by version information bits */
    private ?array $candidates = null;

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self(InfoModulePositionFactory::create(), $logger);
    }

    private function __construct(
        private readonly InfoModulePositionFactoryInterface $infoModulePositionFactory,
        private readonly ?IOLoggerInterface $logger = null
    ) {
    }

    private function __clone()
    {
    }

    public function read(BitMatrix $matrix, Version $versionFromSize): Version
    {
        if ($versionFromSize->value < Version::V07->value) {
            return $versionFromSize;
        }

        $copies = [];
        foreach ([InformationModule::TOP_RIGHT_VERSION_INFO, InformationModule::BOTTOM_LEFT_VERSION_INFO] as $module) {
            $positions = $this->infoModulePositionFactory->createInfoModulePositions($module, $versionFromSize);
            $copies[] = InfoBits::read($matrix, $positions?->positions());
        }
        $this->logger?->input('Version information copies = ' . implode(', ', $copies), ['class' => self::class]);

        $version = $this->closest($copies);
        if ($version === null) {
            $this->logger?->warning(
                "Unreadable version information: version {$versionFromSize->value} deduced from the size",
                ['class' => self::class]
            );

            return $versionFromSize;
        }

        if ($version !== $versionFromSize) {
            throw DecodingException::versionMismatch($version->value, $versionFromSize->size());
        }

        return $version;
    }

    /**
     * @param list<string> $copies the bits of the copies of the version information, in the order of their positions
     * @return Version|null the version whose information is closest to one of the copies, null if none is within 3
     *     errors
     */
    public function closest(array $copies): ?Version
    {
        return InfoBits::closest($copies, $this->candidates(), self::MAX_ERRORS);
    }

    /**
     * @return array<string, Version>
     */
    private function candidates(): array
    {
        if ($this->candidates === null) {
            $this->candidates = [];
            foreach (Version::all() as $version) {
                $bits = VersionInfo::create($version)->bitString();
                if ($bits !== null) {
                    $this->candidates[$bits->toString()] = $version;
                }
            }
        }

        return $this->candidates;
    }
}
