<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\BitMatrixReader\FormatInfoReader;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Decoder\BitMatrixReader\FormatInfoReaderInterface;
use Guillaumetissier\QrCode\Decoder\BitMatrixReader\InfoBits;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\InformationModule;
use Guillaumetissier\QrCode\Enums\Mask;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;
use Guillaumetissier\QrCode\Spec\InfoBuilder\FormatInfoBuilder;
use Guillaumetissier\QrCode\Spec\InfoBuilder\FormatInfoBuilderInterface;
use Guillaumetissier\QrCode\Spec\InfoModulePositions\InfoModulePositionFactory;
use Guillaumetissier\QrCode\Spec\InfoModulePositions\InfoModulePositionFactoryInterface;

/**
 * ISO/IEC 18004:2015 §7.9.1: the format information is a BCH(15,5) code, which corrects up to 3 errors.
 * Both copies are read, and the closest of the 32 valid format informations is kept.
 */
final class FormatInfoReader implements FormatInfoReaderInterface
{
    private const MAX_ERRORS = 3;

    /** @var array<string, array{ErrorCorrectionLevel, Mask}>|null by format information bits */
    private ?array $candidates = null;

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self(FormatInfoBuilder::create(), InfoModulePositionFactory::create(), $logger);
    }

    private function __construct(
        private readonly FormatInfoBuilderInterface $formatInfoBuilder,
        private readonly InfoModulePositionFactoryInterface $infoModulePositionFactory,
        private readonly ?IOLoggerInterface $logger = null
    ) {
    }

    private function __clone()
    {
    }

    public function read(BitMatrix $matrix, Version $version): array
    {
        $copies = [];
        foreach ([InformationModule::HORIZONTAL_FORMAT_INFO, InformationModule::VERTICAL_FORMAT_INFO] as $infoModule) {
            $positions = $this->infoModulePositionFactory->createInfoModulePositions($infoModule, $version);
            $copies[] = InfoBits::read($matrix, $positions?->positions());
        }
        $this->logger?->input('Format information copies = ' . implode(', ', $copies), ['class' => self::class]);

        $formatInfo = InfoBits::closest($copies, $this->candidates(), self::MAX_ERRORS);
        if ($formatInfo === null) {
            throw DecodingException::unreadableFormatInfo();
        }

        [$errorCorrectionLevel, $mask] = $formatInfo;
        $this->logger?->output(
            "ECL = {$errorCorrectionLevel->value}, mask = {$mask->value}",
            ['class' => self::class]
        );

        return $formatInfo;
    }

    /**
     * @return array<string, array{ErrorCorrectionLevel, Mask}>
     */
    private function candidates(): array
    {
        if ($this->candidates === null) {
            $this->candidates = [];
            foreach (ErrorCorrectionLevel::cases() as $errorCorrectionLevel) {
                foreach (Mask::all() as $mask) {
                    $bits = $this->formatInfoBuilder
                        ->withErrorCorrectionLevel($errorCorrectionLevel)
                        ->withMask($mask)
                        ->build()
                        ->toString();
                    $this->candidates[$bits] = [$errorCorrectionLevel, $mask];
                }
            }
        }

        return $this->candidates;
    }
}
