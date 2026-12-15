<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixBuilder\BitMatrixMasker;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Spec\Masker\MaskerFactory;
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\BitMatrixMasker\PenaltyScoreCalculator\{
    PenaltyScoreCalculatorGenerator,
};
use Guillaumetissier\QrCode\Generator\BitMatrixBuilder\BitMatrixMaskerInterface;
use Guillaumetissier\QrCode\Spec\NonDataPositionsInterface;
use Guillaumetissier\QrCode\Enums\Mask;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;
use Guillaumetissier\QrCode\Spec\Masker\MaskerFactoryInterface;

final class BitMatrixMasker implements BitMatrixMaskerInterface
{
    private ?NonDataPositionsInterface $functionPatternPositions = null;

    /**
     * @var (callable(Mask, BitMatrix): void)|null
     */
    private $formatInfoPlacer = null;

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self(
            MaskerFactory::create(),
            PenaltyScoreCalculatorGenerator::create(),
            $logger
        );
    }

    private function __construct(
        private readonly MaskerFactoryInterface $maskerFactory,
        private readonly PenaltyScoreCalculatorGeneratorInterface $penaltyScoreCalculatorFactory,
        private readonly ?IOLoggerInterface $logger = null,
    ) {
    }

    public function withFunctionPatternPositions(NonDataPositionsInterface $functionPositions): self
    {
        $this->functionPatternPositions = $functionPositions;

        return $this;
    }

    /**
     * @param callable(Mask, BitMatrix): void $formatInfoPlacer
     */
    public function withFormatInfoPlacer(callable $formatInfoPlacer): self
    {
        $this->formatInfoPlacer = $formatInfoPlacer;

        return $this;
    }

    /**
     * @return array{Mask, BitMatrix}
     * @throws MissingInfoException
     */
    public function mask(BitMatrix $matrix): array
    {
        if (!$this->functionPatternPositions instanceof NonDataPositionsInterface) {
            throw MissingInfoException::missingInfo('functionPatternPositions', self::class);
        }

        $bestScore = null;
        $bestMatrix = null;
        $bestMask = null;

        foreach (Mask::all() as $mask) {
            $masker = $this->maskerFactory->createMasker($mask);

            $this->logger?->info("Mask the matrix with mask {$mask->value}", ['class' => self::class]);
            $maskedMatrix = $masker
                ->withFunctionPatternPositions($this->functionPatternPositions)
                ->mask($matrix);

            if ($this->formatInfoPlacer !== null) {
                ($this->formatInfoPlacer)($mask, $maskedMatrix);
            }

            $this->logger?->info("Calculate the penalty score of mask {$mask->value}", ['class' => self::class]);
            $score = 0;
            foreach ($this->penaltyScoreCalculatorFactory->generatePenaltyScoreCalculators() as $scoreCalculator) {
                $score += $scoreCalculator->calculateScore($maskedMatrix);
            }

            $this->logger?->info("Penalty score for mask {$mask->value} = {$score}", ['class' => self::class]);

            // if the new score is better (i.e. score is lower), keep that matrix
            if ($bestScore === null || $bestScore > $score) {
                $bestScore = $score;
                $bestMatrix = $maskedMatrix;
                $bestMask = $mask;
            }
        }

        if ($bestMask === null || $bestMatrix === null) {
            throw MissingInfoException::wasNotComputed('best mask', self::class);
        }

        $this->logger?->output("Best matrix was masked with mask {$bestMask->value}", ['class' => self::class]);

        return [$bestMask, $bestMatrix];
    }
}
