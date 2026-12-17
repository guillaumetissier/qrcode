<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode;

use Guillaumetissier\QrCode\Generator\BitMatrixPainter\BitMatrixPainter;
use Guillaumetissier\QrCode\Generator\Commands\Output\OutputOptions;
use Guillaumetissier\QrCode\Common\DataDependentTrait;
use Guillaumetissier\QrCode\Common\ErrorCorrectionLevelDependentTrait;
use Guillaumetissier\QrCode\Generator\Commands\Output\OutputOptionsDependentTrait;
use Guillaumetissier\QrCode\Generator\Encoder\Encoder;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;
use Guillaumetissier\QrCode\Logger\LevelFilteredLogger;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\BitMatrixBuilder;
use Psr\Log\LoggerInterface;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilderInterface;
use Guillaumetissier\QrCode\Generator\BitMatrixPainterInterface;
use Guillaumetissier\QrCode\Generator\EncoderInterface;

final class QrCodeGenerator
{
    use ErrorCorrectionLevelDependentTrait;
    use DataDependentTrait;
    use OutputOptionsDependentTrait;

    public static function create(?LoggerInterface $logger = null, ?string $logLevel = null): self
    {
        $levelFilteredLogger = new LevelFilteredLogger($logger);
        if ($logLevel) {
            $levelFilteredLogger->setLogLevel($logLevel);
        }

        return new self(
            Encoder::create($levelFilteredLogger),
            BitMatrixBuilder::create($levelFilteredLogger),
            BitMatrixPainter::create($levelFilteredLogger),
            $levelFilteredLogger
        );
    }

    private function __construct(
        private readonly EncoderInterface $encoder,
        private readonly BitMatrixBuilderInterface $matrixBuilder,
        private readonly BitMatrixPainterInterface $matrixPainter,
        private readonly ?IOLoggerInterface $logger = null,
    ) {
        $this->withErrorCorrectionLevel(ErrorCorrectionLevel::LOW);
    }

    private function __clone()
    {
    }

    /**
     * @throws MissingInfoException
     */
    public function generate(): void
    {
        $errorCorrectionLevel = $this->errorCorrectionLevel();
        $outputOptions = $this->outputOptions();
        $data = $this->data();

        $this->logger?->notice('###### Encode data ######', ['class' => self::class]);

        $encoder = $this->encoder
            ->withErrorCorrectionLevel($errorCorrectionLevel)
            ->withData($data);

        $encodedData = $encoder->encode();
        $version = $encoder->version();

        $this->logger?->notice('###### Building QR code matrix ######', ['class' => self::class]);

        $matrix = $this->matrixBuilder
            ->withErrorCorrectionLevel($errorCorrectionLevel)
            ->withVersion($version)
            ->withData($encodedData)
            ->build();

        $this->logger?->notice('###### Painting QR code matrix ######', ['class' => self::class]);

        $this->matrixPainter
            ->withOutputOptions($outputOptions)
            ->paint($matrix);

        $this->logger?->notice('###### QR code was generated ######', ['class' => self::class]);
    }
}
