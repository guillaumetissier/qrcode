<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

/**
 * ISO/IEC 18004:2015 table 9
 */
final class V27CodewordBlocks extends BaseCodewordBlocks
{
    public function __construct()
    {
        parent::__construct([
            ErrorCorrectionLevel::LOW->value => [
                [8, new ErrorCorrectionCodePerBlock(152, 122, 15)],
                [4, new ErrorCorrectionCodePerBlock(153, 123, 15)],
            ],
            ErrorCorrectionLevel::MEDIUM->value => [
                [22, new ErrorCorrectionCodePerBlock(73, 45, 14)],
                [3, new ErrorCorrectionCodePerBlock(74, 46, 14)],
            ],
            ErrorCorrectionLevel::QUARTILE->value => [
                [8, new ErrorCorrectionCodePerBlock(53, 23, 15)],
                [26, new ErrorCorrectionCodePerBlock(54, 24, 15)],
            ],
            ErrorCorrectionLevel::HIGH->value => [
                [12, new ErrorCorrectionCodePerBlock(45, 15, 15)],
                [28, new ErrorCorrectionCodePerBlock(46, 16, 15)],
            ],
        ]);
    }
}
