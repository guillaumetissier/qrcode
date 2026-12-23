<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec;

use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\QrCode\BitString\BitStringAwareInterface;

final class DarkModule implements BitStringAwareInterface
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

    public function bitString(): BitStringInterface
    {
        return BitStringImmutable::fromString('1');
    }
}
