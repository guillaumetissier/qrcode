<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\Encoder\ErrorCorrectionCalculator;

use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\GaloisFields\GaloisField;
use Guillaumetissier\QrCode\Common\Helper\BitStringFormatter;
use Guillaumetissier\QrCode\Generator\Encoder\DataSplitter\DataBlockInterface;
use Guillaumetissier\QrCode\Generator\Encoder\ErrorCorrectionCalculatorInterface;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;
use Guillaumetissier\ReedSolomon\ReedSolomon;

/**
 * ISO/IEC 18004:2015 §7.5.2: the error correction codewords of a block are the Reed-Solomon code of its data
 * codewords over GF(256) (primitive polynomial 0x11D), with the generator polynomial (x - α^0)(x - α^1)…
 */
final class ErrorCorrectionCalculator implements ErrorCorrectionCalculatorInterface
{
    private const BITS_PER_CODEWORD = 8;
    private const FIRST_CONSECUTIVE_ROOT = 0;

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new ErrorCorrectionCalculator(
            ReedSolomon::create(new GaloisField(256), self::FIRST_CONSECUTIVE_ROOT),
            $logger
        );
    }

    private function __construct(
        private readonly ReedSolomon $reedSolomon,
        private readonly ?IOLoggerInterface $logger = null,
    ) {
    }

    /**
     * @param DataBlockInterface $dataBlock
     * @return BitStringInterface
     */
    public function calculateErrorCorrection(DataBlockInterface $dataBlock): BitStringInterface
    {
        $this->logger?->input(
            [
                'num' => $dataBlock->numErrorCorrectionCodewords(),
                'dataBlock' => PHP_EOL . BitStringFormatter::format($dataBlock->data()),
            ],
            ['class' => self::class]
        );

        $ecCodewords = $this->reedSolomon->encode(
            array_map(
                fn(string $codeword): int => (int) bindec($codeword),
                str_split($dataBlock->data()->toString(), self::BITS_PER_CODEWORD)
            ),
            $dataBlock->numErrorCorrectionCodewords()
        );

        $errorCorrection = BitStringImmutable::fromString(implode('', array_map(
            fn(int $codeword): string => sprintf('%08b', $codeword),
            $ecCodewords
        )));

        $this->logger?->output(
            "Error correction =" . PHP_EOL . BitStringFormatter::format($errorCorrection),
            ['class' => self::class]
        );

        return $errorCorrection;
    }
}
