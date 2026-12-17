<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\Commands\Output;

use Guillaumetissier\QrCode\Generator\BitMatrixPainter\File\FileType;

interface OutputOptionsInterface
{
    public function contentType(): ?string;

    public function filename(): ?string;

    public function fileType(): FileType;

    public function isConsole(): bool;

    public function quality(): int;

    public function scale(): int;
}
