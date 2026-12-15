<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\Encoder\ErrorCorrectionCalculator\RemainderCalculator;

use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\GaloisFields\GaloisField;
use Guillaumetissier\GaloisFields\Polynomial\PolynomialConverter;
use Guillaumetissier\GaloisFields\Polynomial\PolynomialFormatter;
use Guillaumetissier\GaloisFields\Polynomial\PolynomialInterface;
use Guillaumetissier\QrCode\Generator\Encoder\ErrorCorrectionCalculator\RemainderCalculatorInterface;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;

final class RemainderCalculator implements RemainderCalculatorInterface
{
    private const BITS_PER_CODEWORD = 8;

    private ?PolynomialInterface $generatorPolynomial = null;

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new RemainderCalculator(new PolynomialConverter(new GaloisField(256)), $logger);
    }

    private function __construct(
        private readonly PolynomialConverter $polynomialConverter,
        private readonly ?IOLoggerInterface $logger = null
    ) {
    }

    public function withGeneratorPolynomial(PolynomialInterface $generatorPolynomial): self
    {
        $this->generatorPolynomial = $generatorPolynomial;

        return $this;
    }

    public function calculate(BitStringInterface $dataBitString): BitStringImmutable
    {
        if ($this->generatorPolynomial === null) {
            throw MissingInfoException::missingInfo('generatorPolynomial', self::class);
        }

        // ISO/IEC 18004:2015 §7.5.2: the EC codewords are the remainder of D(x)·x^n divided by g(x),
        // where n is the number of EC codewords (the degree of the generator polynomial)
        $numEcCodewords = $this->generatorPolynomial->degree();
        $ecBitCount = $numEcCodewords * self::BITS_PER_CODEWORD;
        $dataPolynomial = $this->polynomialConverter->fromBinaryString(
            $dataBitString->toString() . str_repeat('0', $ecBitCount)
        );
        $remainder = $dataPolynomial->mod($this->generatorPolynomial);

        $this->logger?->output(
            'Remainder = ' . PolynomialFormatter::toAlphaString($remainder),
            ['class' => self::class]
        );

        // leading zero coefficients of the remainder are still EC codewords: always return n codewords
        return BitStringImmutable::fromString(
            str_pad($this->polynomialConverter->toBinaryString($remainder), $ecBitCount, '0', STR_PAD_LEFT)
        );
    }
}
