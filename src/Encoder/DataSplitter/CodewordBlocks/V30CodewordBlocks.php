<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

/**
 * ISO/IEC 18004:2015 table 9
 */
final class V30CodewordBlocks extends BaseCodewordBlocks
{
    public function __construct()
    {
        parent::__construct([
            ErrorCorrectionLevel::LOW->value => [
                [5, new ErrorCorrectionCodePerBlock(145, 115, 15)],
                [10, new ErrorCorrectionCodePerBlock(146, 116, 15)],
            ],
            ErrorCorrectionLevel::MEDIUM->value => [
                [19, new ErrorCorrectionCodePerBlock(75, 47, 14)],
                [10, new ErrorCorrectionCodePerBlock(76, 48, 14)],
            ],
            ErrorCorrectionLevel::QUARTILE->value => [
                [15, new ErrorCorrectionCodePerBlock(54, 24, 15)],
                [25, new ErrorCorrectionCodePerBlock(55, 25, 15)],
            ],
            ErrorCorrectionLevel::HIGH->value => [
                [23, new ErrorCorrectionCodePerBlock(45, 15, 15)],
                [25, new ErrorCorrectionCodePerBlock(46, 16, 15)],
            ],
        ]);
    }
}
