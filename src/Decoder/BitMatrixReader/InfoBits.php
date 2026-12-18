<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\BitMatrixReader;

use Generator;
use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Common\Position;

/**
 * Reading of the format and version information: their bits, and the valid value closest to them.
 */
final class InfoBits
{
    /**
     * @param Generator<Position>|null $positions
     * @return string the bits read, in the order of the positions (dark module = 1)
     */
    public static function read(BitMatrix $matrix, ?Generator $positions): string
    {
        $bits = '';
        foreach ($positions ?? [] as $position) {
            $bits .= $matrix->value($position->row(), $position->col()) === 1 ? '1' : '0';
        }

        return $bits;
    }

    /**
     * @template T
     * @param list<string> $readBits the copies read in the symbol
     * @param array<int|string, T> $candidates valid values, by bit string (PHP turns some of them into int keys)
     * @return T|null the candidate closest to one of the copies, null if none is within $maxErrors bits
     */
    public static function closest(array $readBits, array $candidates, int $maxErrors): mixed
    {
        $closest = null;
        $minDistance = $maxErrors + 1;
        foreach ($candidates as $bits => $candidate) {
            foreach ($readBits as $read) {
                $distance = self::hammingDistance((string) $bits, $read);
                if ($distance < $minDistance) {
                    $minDistance = $distance;
                    $closest = $candidate;
                }
            }
        }

        return $closest;
    }

    public static function hammingDistance(string $a, string $b): int
    {
        if (strlen($a) !== strlen($b)) {
            return PHP_INT_MAX;
        }

        return substr_count(decbin((int) bindec($a) ^ (int) bindec($b)), '1');
    }
}
