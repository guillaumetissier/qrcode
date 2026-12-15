<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

/**
 * ISO/IEC 18004:2015 table 9
 */
final class V29CodewordBlocks extends BaseCodewordBlocks
{
    public function __construct()
    {
        parent::__construct([
            ErrorCorrectionLevel::LOW->value => [
                [7, new ErrorCorrectionCodePerBlock(146, 116, 15)],
                [7, new ErrorCorrectionCodePerBlock(147, 117, 15)],
            ],
            ErrorCorrectionLevel::MEDIUM->value => [
                [21, new ErrorCorrectionCodePerBlock(73, 45, 14)],
                [7, new ErrorCorrectionCodePerBlock(74, 46, 14)],
            ],
            ErrorCorrectionLevel::QUARTILE->value => [
                [1, new ErrorCorrectionCodePerBlock(53, 23, 15)],
                [37, new ErrorCorrectionCodePerBlock(54, 24, 15)],
            ],
            ErrorCorrectionLevel::HIGH->value => [
                [19, new ErrorCorrectionCodePerBlock(45, 15, 15)],
                [26, new ErrorCorrectionCodePerBlock(46, 16, 15)],
            ],
        ]);
    }
}
