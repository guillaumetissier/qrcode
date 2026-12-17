<?php

namespace Guillaumetissier\QrCode\Tests\Spec\Masker;

use Generator;
use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Spec\Masker\Masker4;
use Guillaumetissier\QrCode\Spec\Masker\Masker5;
use Guillaumetissier\QrCode\Spec\Masker\Masker6;
use Guillaumetissier\QrCode\Spec\Masker\Masker7;
use Guillaumetissier\QrCode\Spec\Masker\MaskerInterface;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Enums\Version;

final class Masker7Test extends MaskerTestCase
{
    protected function createMasker(): MaskerInterface
    {
        return new Masker7();
    }

    public static function dataMask(): Generator
    {
        yield [
            BitMatrix::zeros(Version::V01->size()),
            '█ █ █ █ █ █ █ █ █ █ █' . PHP_EOL .
            '   ███   ███   ███   ' . PHP_EOL .
            '█   ███   ███   ███  ' . PHP_EOL .
            ' █ █ █ █ █ █ █ █ █ █ ' . PHP_EOL .
            '███   ███   ███   ███' . PHP_EOL .
            ' ███   ███   ███   ██' . PHP_EOL .
            '█ █ █ █ █ █ █ █ █ █ █' . PHP_EOL .
            '   ███   ███   ███   ' . PHP_EOL .
            '█   ███   ███   ███  ' . PHP_EOL .
            ' █ █ █ █ █ █ █ █ █ █ ' . PHP_EOL .
            '███   ███   ███   ███' . PHP_EOL .
            ' ███   ███   ███   ██' . PHP_EOL .
            '█ █ █ █ █ █ █ █ █ █ █' . PHP_EOL .
            '   ███   ███   ███   ' . PHP_EOL .
            '█   ███   ███   ███  ' . PHP_EOL .
            ' █ █ █ █ █ █ █ █ █ █ ' . PHP_EOL .
            '███   ███   ███   ███' . PHP_EOL .
            ' ███   ███   ███   ██' . PHP_EOL .
            '█ █ █ █ █ █ █ █ █ █ █' . PHP_EOL .
            '   ███   ███   ███   ' . PHP_EOL .
            '█   ███   ███   ███  ' . PHP_EOL,
        ];

        yield [
            BitMatrix::ones(Version::V01->size()),
            ' █ █ █ █ █ █ █ █ █ █ ' . PHP_EOL .
            '███   ███   ███   ███' . PHP_EOL .
            ' ███   ███   ███   ██' . PHP_EOL .
            '█ █ █ █ █ █ █ █ █ █ █' . PHP_EOL .
            '   ███   ███   ███   ' . PHP_EOL .
            '█   ███   ███   ███  ' . PHP_EOL .
            ' █ █ █ █ █ █ █ █ █ █ ' . PHP_EOL .
            '███   ███   ███   ███' . PHP_EOL .
            ' ███   ███   ███   ██' . PHP_EOL .
            '█ █ █ █ █ █ █ █ █ █ █' . PHP_EOL .
            '   ███   ███   ███   ' . PHP_EOL .
            '█   ███   ███   ███  ' . PHP_EOL .
            ' █ █ █ █ █ █ █ █ █ █ ' . PHP_EOL .
            '███   ███   ███   ███' . PHP_EOL .
            ' ███   ███   ███   ██' . PHP_EOL .
            '█ █ █ █ █ █ █ █ █ █ █' . PHP_EOL .
            '   ███   ███   ███   ' . PHP_EOL .
            '█   ███   ███   ███  ' . PHP_EOL .
            ' █ █ █ █ █ █ █ █ █ █ ' . PHP_EOL .
            '███   ███   ███   ███' . PHP_EOL .
            ' ███   ███   ███   ██' . PHP_EOL,
        ];
    }

    public static function dataMaskWithFunctionPatternPositions(): Generator
    {
        $positions = [];
        foreach ([2, 3, 4, 5] as $col) {
            for ($row = 0; $row < Version::V01->size(); $row++) {
                $positions[] = Position::fromTopLeft($col, $row);
            }
        }

        yield [
            BitMatrix::zeros(Version::V01->size()),
            $positions,
            '█     █ █ █ █ █ █ █ █' . PHP_EOL .
            '         ███   ███   ' . PHP_EOL .
            '█     █   ███   ███  ' . PHP_EOL .
            ' █     █ █ █ █ █ █ █ ' . PHP_EOL .
            '██    ███   ███   ███' . PHP_EOL .
            ' █     ███   ███   ██' . PHP_EOL .
            '█     █ █ █ █ █ █ █ █' . PHP_EOL .
            '         ███   ███   ' . PHP_EOL .
            '█     █   ███   ███  ' . PHP_EOL .
            ' █     █ █ █ █ █ █ █ ' . PHP_EOL .
            '██    ███   ███   ███' . PHP_EOL .
            ' █     ███   ███   ██' . PHP_EOL .
            '█     █ █ █ █ █ █ █ █' . PHP_EOL .
            '         ███   ███   ' . PHP_EOL .
            '█     █   ███   ███  ' . PHP_EOL .
            ' █     █ █ █ █ █ █ █ ' . PHP_EOL .
            '██    ███   ███   ███' . PHP_EOL .
            ' █     ███   ███   ██' . PHP_EOL .
            '█     █ █ █ █ █ █ █ █' . PHP_EOL .
            '         ███   ███   ' . PHP_EOL .
            '█     █   ███   ███  ' . PHP_EOL,
        ];

        yield [
            BitMatrix::ones(Version::V01->size()),
            $positions,
            ' █████ █ █ █ █ █ █ █ ' . PHP_EOL .
            '█████████   ███   ███' . PHP_EOL .
            ' █████ ███   ███   ██' . PHP_EOL .
            '█ █████ █ █ █ █ █ █ █' . PHP_EOL .
            '  ████   ███   ███   ' . PHP_EOL .
            '█ █████   ███   ███  ' . PHP_EOL .
            ' █████ █ █ █ █ █ █ █ ' . PHP_EOL .
            '█████████   ███   ███' . PHP_EOL .
            ' █████ ███   ███   ██' . PHP_EOL .
            '█ █████ █ █ █ █ █ █ █' . PHP_EOL .
            '  ████   ███   ███   ' . PHP_EOL .
            '█ █████   ███   ███  ' . PHP_EOL .
            ' █████ █ █ █ █ █ █ █ ' . PHP_EOL .
            '█████████   ███   ███' . PHP_EOL .
            ' █████ ███   ███   ██' . PHP_EOL .
            '█ █████ █ █ █ █ █ █ █' . PHP_EOL .
            '  ████   ███   ███   ' . PHP_EOL .
            '█ █████   ███   ███  ' . PHP_EOL .
            ' █████ █ █ █ █ █ █ █ ' . PHP_EOL .
            '█████████   ███   ███' . PHP_EOL .
            ' █████ ███   ███   ██' . PHP_EOL,
        ];
    }
}
