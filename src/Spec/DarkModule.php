<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec;

use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\BitStringInterface as BaseBitStringInterface;
use Guillaumetissier\QrCode\BitString\BitStringInterface;

final class DarkModule implements BitStringInterface
{
    public static function create(): self
    {
        return new self();
    }

    private function __construct()
    {
    }

    private function __clone()
    {
    }

    public function bitString(): BaseBitStringInterface
    {
        return BitStringImmutable::fromString('1');
    }
}
