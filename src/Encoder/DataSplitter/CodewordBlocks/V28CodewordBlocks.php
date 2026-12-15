<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

/**
 * ISO/IEC 18004:2015 table 9
 */
final class V28CodewordBlocks extends BaseCodewordBlocks
{
    public function __construct()
    {
        parent::__construct([
            ErrorCorrectionLevel::LOW->value => [
                [3, new ErrorCorrectionCodePerBlock(147, 117, 15)],
                [10, new ErrorCorrectionCodePerBlock(148, 118, 15)],
            ],
            ErrorCorrectionLevel::MEDIUM->value => [
                [3, new ErrorCorrectionCodePerBlock(73, 45, 14)],
                [23, new ErrorCorrectionCodePerBlock(74, 46, 14)],
            ],
            ErrorCorrectionLevel::QUARTILE->value => [
                [4, new ErrorCorrectionCodePerBlock(54, 24, 15)],
                [31, new ErrorCorrectionCodePerBlock(55, 25, 15)],
            ],
            ErrorCorrectionLevel::HIGH->value => [
                [11, new ErrorCorrectionCodePerBlock(45, 15, 15)],
                [31, new ErrorCorrectionCodePerBlock(46, 16, 15)],
            ],
        ]);
    }
}
