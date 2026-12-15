<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\BitMatrixBuilder\BitMatrixMasker\PenaltyScoreCalculator;

use Guillaumetissier\QrCode\BitMatrixBuilder\BitMatrixCreator\BitMatrix;
use Guillaumetissier\QrCode\Enums\WeightedPenaltyScore;

/**
 * ISO/IEC 18004:2015 §7.8.3.1, table 11, feature 3: a 1:1:3:1:1 (dark:light:dark:light:dark) pattern
 * in a row or a column, preceded or followed by a light area 4 modules wide, i.e. 1011101 0000 or 0000 1011101.
 * Each such pattern scores N3 once. Modules outside the symbol (quiet zone) are light.
 */
final class Ratio11311PatternInRowColCalculator implements PenaltyScoreCalculatorInterface
{
    private const FINDER_LIKE_PATTERN = [1, 0, 1, 1, 1, 0, 1];
    private const LIGHT_AREA_WIDTH = 4;

    public function calculateScore(BitMatrix $matrix): int
    {
        $size = $matrix->size();
        $score = 0;

        for ($row = 0; $row < $size; $row++) {
            $score += $this->checkForPatterns($matrix->rowValues($row));
        }

        for ($col = 0; $col < $size; $col++) {
            $score += $this->checkForPatterns($matrix->colValues($col));
        }

        return $score;
    }

    /**
     * @param array<int|null> $line
     */
    private function checkForPatterns(array $line): int
    {
        $line = array_values($line);
        $length = count($line);
        $pLen = count(self::FINDER_LIKE_PATTERN);
        $score = 0;

        for ($i = 0; $i <= $length - $pLen; $i++) {
            if (array_slice($line, $i, $pLen) !== self::FINDER_LIKE_PATTERN) {
                continue;
            }

            if (
                $this->isLight($line, $i - self::LIGHT_AREA_WIDTH, $i)
                || $this->isLight($line, $i + $pLen, $i + $pLen + self::LIGHT_AREA_WIDTH)
            ) {
                $score += WeightedPenaltyScore::N3->toInt();
            }
        }

        return $score;
    }

    /**
     * Whether the modules from $from (included) to $to (excluded) are all light.
     *
     * @param list<int|null> $line
     */
    private function isLight(array $line, int $from, int $to): bool
    {
        for ($i = max(0, $from); $i < min(count($line), $to); $i++) {
            if ($line[$i] !== 0) {
                return false;
            }
        }

        return true;
    }
}
