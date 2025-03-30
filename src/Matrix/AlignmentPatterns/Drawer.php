<?php

namespace ThePhpGuild\QrCode\Matrix\AlignmentPatterns;

use ThePhpGuild\QrCode\DataEncoder\Version\Version;
use ThePhpGuild\QrCode\Matrix\AbstractPatternDrawer;
use ThePhpGuild\QrCode\Matrix\QrMatrix;

class Drawer extends AbstractPatternDrawer
{
    private ?Version $version = null;

    public function __construct(private readonly Positions $positions)
    {
    }

    public function setVersion(?Version $version): self
    {
        $this->version = $version;

        return $this;
    }

    public function draw(): QrMatrix
    {
        if ($this->version->value < 2) {
            return $this->matrix;
        }

        $alignmentPositions = $this->positions->getPositions();

        foreach ($alignmentPositions as [$centerX, $centerY]) {
            for ($x = -2; $x <= 2; $x++) {
                for ($y = -2; $y <= 2; $y++) {
                    $this->matrix->set(
                        $centerX + $x,
                        $centerY + $y,
                        (abs($x) == 2 || abs($y) == 2 || ($x == 0 && $y == 0))
                    );
                }
            }
        }

        return $this->matrix;
    }
}
