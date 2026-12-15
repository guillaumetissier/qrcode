<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec\Masker;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Spec\NonDataPositions;
use Guillaumetissier\QrCode\Spec\NonDataPositionsInterface;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Exception\MissingInfoException;

abstract class AbstractMasker implements MaskerInterface
{
    private ?NonDataPositionsInterface $functionPatternPositions = null;

    public function withFunctionPatternPositions(NonDataPositionsInterface $functionPatternPositions): static
    {
        $this->functionPatternPositions = $functionPatternPositions;

        return $this;
    }

    /**
     * @throws MissingInfoException
     */
    public function mask(BitMatrix $originalMatrix): BitMatrix
    {
        if (!$this->functionPatternPositions instanceof NonDataPositions) {
            throw MissingInfoException::missingInfo('functionPatternPositions', self::class);
        }

        $maskedMatrix = BitMatrix::fromMatrix($originalMatrix);
        foreach ($maskedMatrix->values() as $positionValue) {
            [$position, $value] = $positionValue;
            if ($value === null) {
                continue;
            }
            if (!$this->functionPatternPositions->isAFunctionPatternPosition($position)) {
                $maskedMatrix->setValue($position, $this->maskPixel($value, $position));
            }
        }

        return $maskedMatrix;
    }

    abstract protected function maskPixel(int $value, Position $position): int;
}
