<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder\ErrorCorrector;

use Guillaumetissier\GaloisFields\GaloisField;
use Guillaumetissier\QrCode\Decoder\Decoder\Deinterleaver\CodewordBlock;
use Guillaumetissier\QrCode\Decoder\Decoder\ErrorCorrectorInterface;
use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;
use Guillaumetissier\ReedSolomon\DecodedCodeword;
use Guillaumetissier\ReedSolomon\Exception\TooManyErrorsException;
use Guillaumetissier\ReedSolomon\ReedSolomon;

/**
 * Corrects a block with its Reed-Solomon error correction codewords (ISO/IEC 18004:2015 §7.5.2: GF(256),
 * generator polynomial (x - α^0)(x - α^1)…), the reverse of ErrorCorrectionCalculator.
 */
final class ErrorCorrector implements ErrorCorrectorInterface
{
    private const FIRST_CONSECUTIVE_ROOT = 0;

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self(ReedSolomon::create(new GaloisField(256), self::FIRST_CONSECUTIVE_ROOT), $logger);
    }

    private function __construct(
        private readonly ReedSolomon $reedSolomon,
        private readonly ?IOLoggerInterface $logger = null
    ) {
    }

    private function __clone()
    {
    }

    public function correct(CodewordBlock $block, int $index): DecodedCodeword
    {
        try {
            $decoded = $this->reedSolomon->decode($block->codewords(), $block->numErrorCorrectionCodewords());
        } catch (TooManyErrorsException) {
            throw DecodingException::uncorrectableBlock($index);
        }

        if ($decoded->hasErrors()) {
            $this->logger?->info(
                "Block $index: {$decoded->numErrors()} codewords corrected",
                ['class' => self::class]
            );
        }

        return $decoded;
    }
}
