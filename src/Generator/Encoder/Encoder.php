<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\Encoder;

use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\QrCode\BitString\CharCountIndicator;
use Guillaumetissier\QrCode\BitString\CharCountIndicatorInterface;
use Guillaumetissier\QrCode\BitString\EciHeader;
use Guillaumetissier\QrCode\BitString\ModeIndicator;
use Guillaumetissier\QrCode\BitString\ModeIndicatorInterface;
use Guillaumetissier\QrCode\Common\DataDependentTrait;
use Guillaumetissier\QrCode\Common\ErrorCorrectionLevelDependentTrait;
use Guillaumetissier\QrCode\Common\Helper\BitStringFormatter;
use Guillaumetissier\QrCode\Generator\Encoder\DataAnalyser\Mode\ModeDetector;
use Guillaumetissier\QrCode\Generator\Encoder\DataAnalyser\Version\Selector\VersionSelectorFactory;
use Guillaumetissier\QrCode\Generator\Encoder\DataSplitter\DataSplitter;
use Guillaumetissier\QrCode\Generator\Encoder\DataEncoder\DataEncoder;
use Guillaumetissier\QrCode\Generator\Encoder\ErrorCorrectionCalculator\ErrorCorrectionCalculator;
use Guillaumetissier\QrCode\Generator\Encoder\DataAssembler\DataAssembler;
use Guillaumetissier\QrCode\Spec\DataCodewordsCounter\DataCodewordsCounterFactory;
use Guillaumetissier\QrCode\Spec\DataCodewordsCounter\DataCodewordsCounterFactoryInterface;
use Guillaumetissier\QrCode\Generator\EncoderInterface;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\Mode;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\DataTooVoluminousException;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;

final class Encoder implements EncoderInterface
{
    use DataDependentTrait;
    use ErrorCorrectionLevelDependentTrait;

    private ?Version $version = null;

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self(
            ModeDetector::create($logger),
            VersionSelectorFactory::create($logger),
            DataEncoder::create($logger),
            DataSplitter::create($logger),
            ErrorCorrectionCalculator::create($logger),
            DataAssembler::create($logger),
            EciHeader::create(),
            ModeIndicator::create(),
            CharCountIndicator::create(),
            DataCodewordsCounterFactory::create(),
            $logger
        );
    }

    private function __construct(
        private readonly ModeDetectorInterface $modeDetector,
        private readonly VersionSelectorFactoryInterface $versionSelectorFactory,
        private readonly DataEncoderInterface $dataEncoder,
        private readonly DataSplitterInterface $dataSplitter,
        private readonly ErrorCorrectionCalculatorInterface $errorCorrectionCoder,
        private readonly DataAssemblerInterface $finalCodewordsAssembler,
        private readonly EciHeader $eciHeader,
        private readonly ModeIndicatorInterface $modeIndicator,
        private readonly CharCountIndicatorInterface $charCountIndicator,
        private readonly DataCodewordsCounterFactoryInterface $dataCodewordsCounterFactory,
        private readonly ?IOLoggerInterface $logger = null,
    ) {
    }

    public function version(): Version
    {
        if ($this->version === null) {
            throw MissingInfoException::wasNotComputed("version", self::class);
        }

        return $this->version;
    }

    /**
     * @throws MissingInfoException
     */
    public function encode(): BitStringInterface
    {
        $data = $this->data();
        $errorCorrectionLevel = $this->errorCorrectionLevel();

        $this->logger?->notice('------ Detecting mode ------', ['class' => self::class]);

        $mode = $this->modeDetector->withData($data)->detect();

        $this->logger?->notice('------ Detecting version ------', ['class' => self::class]);

        $this->version = $this->versionSelectorFactory
            ->getVersionSelector($mode, $errorCorrectionLevel)
            ->selectVersion(strlen($data));

        if ($this->eciHeader->isRequired($mode, $data)) {
            $this->version = $this->versionFittingEciHeader($this->version, $mode, $data, $errorCorrectionLevel);
        }

        $this->logger?->notice('------ Encoding data ------', ['class' => self::class]);

        $encodedBitString = $this->dataEncoder
            ->withData($data)
            ->withMode($mode)
            ->withVersion($this->version)
            ->withErrorCorrectionLevel($errorCorrectionLevel)
            ->encode();

        $this->logger?->notice('------ Splitting encoded data ------', ['class' => self::class]);

        $dataBlocks = $this->dataSplitter
            ->withVersion($this->version)
            ->withErrorCorrectionLevel($errorCorrectionLevel)
            ->split($encodedBitString);

        $this->logger?->notice('------ Calculating error codes ------', ['class' => self::class]);

        $ecBlocks = [];
        foreach ($dataBlocks as $dataBlock) {
            $ecBlocks[] = $this->errorCorrectionCoder->calculateErrorCorrection($dataBlock);
        }

        $this->logger?->notice('------ Assembling data and error codes ------', ['class' => self::class]);

        return $this->finalCodewordsAssembler->assemble($dataBlocks, $ecBlocks);
    }

    /**
     * The capacity tables used to select the version do not count the 12 bits of the ECI header: take the
     * next version as long as the ECI header, the mode indicator, the character count indicator and the data
     * do not fit in the data codewords.
     *
     * @throws DataTooVoluminousException
     * @throws MissingInfoException
     */
    private function versionFittingEciHeader(
        Version $version,
        Mode $mode,
        string $data,
        ErrorCorrectionLevel $errorCorrectionLevel
    ): Version {
        $dataCodewordsCounter = $this->dataCodewordsCounterFactory->getDataCodewordsCounter($errorCorrectionLevel);

        while (true) {
            $bitCount = $this->eciHeader->bitString()->bitCount()
                + $this->modeIndicator->withMode($mode)->bitString()->bitCount()
                + $this->charCountIndicator->withMode($mode)->withVersion($version)->withData($data)->bitString()
                    ->bitCount()
                + 8 * strlen($data);

            if ($bitCount <= 8 * $dataCodewordsCounter->withVersion($version)->count()) {
                return $version;
            }

            $nextVersion = Version::tryFrom($version->value + 1);
            if ($nextVersion === null) {
                throw new DataTooVoluminousException();
            }

            $this->logger?->info("ECI header does not fit in version {$version->value}", ['class' => self::class]);
            $version = $nextVersion;
        }
    }
}
