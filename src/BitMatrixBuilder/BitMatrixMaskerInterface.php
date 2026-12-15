<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\BitMatrixBuilder;

use Guillaumetissier\QrCode\BitMatrixBuilder\BitMatrixCreator\BitMatrix;
use Guillaumetissier\QrCode\BitMatrixBuilder\FunctionPatterns\NonDataPositionsInterface;
use Guillaumetissier\QrCode\Enums\Mask;

interface BitMatrixMaskerInterface
{
    public function withFunctionPatternPositions(NonDataPositionsInterface $functionPositions): self;

    /**
     * Places the format information of a mask in the matrix masked with it, before its penalty score is
     * calculated (ISO/IEC 18004:2015 §7.8.3: masks are evaluated on the symbol with its format information).
     *
     * @param callable(Mask, BitMatrix): void $formatInfoPlacer
     */
    public function withFormatInfoPlacer(callable $formatInfoPlacer): self;

    /**
     * @return array{Mask, BitMatrix}
     */
    public function mask(BitMatrix $matrix): array;
}
