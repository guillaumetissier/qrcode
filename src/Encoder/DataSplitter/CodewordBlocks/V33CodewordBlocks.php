<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

/**
 * ISO/IEC 18004:2015 table 9
 */
final class V33CodewordBlocks extends BaseCodewordBlocks
{
    public function __construct()
    {
        parent::__construct([
            ErrorCorrectionLevel::LOW->value => [
                [17, new ErrorCorrectionCodePerBlock(145, 115, 15)],
                [1, new ErrorCorrectionCodePerBlock(146, 116, 15)],
            ],
            ErrorCorrectionLevel::MEDIUM->value => [
                [14, new ErrorCorrectionCodePerBlock(74, 46, 14)],
                [21, new ErrorCorrectionCodePerBlock(75, 47, 14)],
            ],
            ErrorCorrectionLevel::QUARTILE->value => [
                [29, new ErrorCorrectionCodePerBlock(54, 24, 15)],
                [19, new ErrorCorrectionCodePerBlock(55, 25, 15)],
            ],
            ErrorCorrectionLevel::HIGH->value => [
                [11, new ErrorCorrectionCodePerBlock(45, 15, 15)],
                [46, new ErrorCorrectionCodePerBlock(46, 16, 15)],
            ],
        ]);
    }
}
