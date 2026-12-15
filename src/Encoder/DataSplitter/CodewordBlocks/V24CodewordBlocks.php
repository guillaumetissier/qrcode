<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

/**
 * ISO/IEC 18004:2015 table 9
 */
final class V24CodewordBlocks extends BaseCodewordBlocks
{
    public function __construct()
    {
        parent::__construct([
            ErrorCorrectionLevel::LOW->value => [
                [6, new ErrorCorrectionCodePerBlock(147, 117, 15)],
                [4, new ErrorCorrectionCodePerBlock(148, 118, 15)],
            ],
            ErrorCorrectionLevel::MEDIUM->value => [
                [6, new ErrorCorrectionCodePerBlock(73, 45, 14)],
                [14, new ErrorCorrectionCodePerBlock(74, 46, 14)],
            ],
            ErrorCorrectionLevel::QUARTILE->value => [
                [11, new ErrorCorrectionCodePerBlock(54, 24, 15)],
                [16, new ErrorCorrectionCodePerBlock(55, 25, 15)],
            ],
            ErrorCorrectionLevel::HIGH->value => [
                [30, new ErrorCorrectionCodePerBlock(46, 16, 15)],
                [2, new ErrorCorrectionCodePerBlock(47, 17, 15)],
            ],
        ]);
    }
}
