<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder;

use Guillaumetissier\QrCode\Decoder\BitMatrixReader\SymbolCodewords;
use Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder\DataDecoder;
use Guillaumetissier\QrCode\Decoder\Decoder\Deinterleaver\Deinterleaver;
use Guillaumetissier\QrCode\Decoder\Decoder\ErrorCorrector\ErrorCorrector;
use Guillaumetissier\QrCode\Decoder\DecodedQrCode;
use Guillaumetissier\QrCode\Decoder\DecoderInterface;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;

/**
 * Reverse of Encoder: separates the blocks, corrects each of them, then decodes the data codewords.
 */
final class Decoder implements DecoderInterface
{
    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self(
            Deinterleaver::create($logger),
            ErrorCorrector::create($logger),
            DataDecoder::create($logger),
            $logger
        );
    }

    private function __construct(
        private readonly DeinterleaverInterface $deinterleaver,
        private readonly ErrorCorrectorInterface $errorCorrector,
        private readonly DataDecoderInterface $dataDecoder,
        private readonly ?IOLoggerInterface $logger = null
    ) {
    }

    private function __clone()
    {
    }

    public function decode(SymbolCodewords $symbolCodewords): DecodedQrCode
    {
        $version = $symbolCodewords->version();
        $errorCorrectionLevel = $symbolCodewords->errorCorrectionLevel();

        $this->logger?->notice('------ Separating blocks ------', ['class' => self::class]);
        $blocks = $this->deinterleaver->deinterleave($symbolCodewords->codewords(), $version, $errorCorrectionLevel);

        $this->logger?->notice('------ Correcting errors ------', ['class' => self::class]);
        $dataCodewords = [];
        $numCorrectedCodewords = 0;
        foreach ($blocks as $index => $block) {
            $corrected = $this->errorCorrector->correct($block, $index);
            $dataCodewords = [...$dataCodewords, ...$corrected->data()];
            $numCorrectedCodewords += $corrected->numErrors();
        }

        $this->logger?->notice('------ Decoding data ------', ['class' => self::class]);
        $text = $this->dataDecoder->decode($dataCodewords, $version);

        return new DecodedQrCode(
            $text,
            $version,
            $errorCorrectionLevel,
            $symbolCodewords->mask(),
            $numCorrectedCodewords
        );
    }
}
