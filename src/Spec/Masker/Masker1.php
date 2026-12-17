<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec\Masker;

use Guillaumetissier\QrCode\Common\Position;

final class Masker1 extends AbstractMasker
{
    protected function maskPixel(int $value, Position $position): int
    {
        return $value ^ ($position->row() % 2 === 0);
    }
}
