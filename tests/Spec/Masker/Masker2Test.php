<?php

namespace Guillaumetissier\QrCode\Tests\Spec\Masker;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Spec\Masker\Masker2;
use Guillaumetissier\QrCode\Spec\Masker\MaskerInterface;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Enums\Version;

final class Masker2Test extends MaskerTestCase
{
    protected function createMasker(): MaskerInterface
    {
        return new Masker2();
    }

    public static function dataMask(): \Generator
    {
        yield [
            BitMatrix::zeros(Version::V01->size()),
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL,
        ];

        yield [
            BitMatrix::ones(Version::V01->size()),
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL,
        ];
    }

    public static function dataMaskWithFunctionPatternPositions(): \Generator
    {
        $positions = [];
        foreach ([5, 17, 18] as $row) {
            for ($col = 0; $col < Version::V01->size(); $col++) {
                $positions[] = Position::fromTopLeft($col, $row);
            }
        }

        yield [
            BitMatrix::zeros(Version::V01->size()),
            $positions,
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '                     ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '                     ' . PHP_EOL .
            '                     ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL .
            '█  █  █  █  █  █  █  ' . PHP_EOL,
        ];

        yield [
            BitMatrix::ones(Version::V01->size()),
            $positions,
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            '█████████████████████' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            '█████████████████████' . PHP_EOL .
            '█████████████████████' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL .
            ' ██ ██ ██ ██ ██ ██ ██' . PHP_EOL,
        ];
    }
}
