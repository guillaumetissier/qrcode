<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

/**
 * ISO/IEC 18004:2015 table 9
 */
final class V26CodewordBlocks extends BaseCodewordBlocks
{
    public function __construct()
    {
        parent::__construct([
            ErrorCorrectionLevel::LOW->value => [
                [10, new ErrorCorrectionCodePerBlock(142, 114, 14)],
                [2, new ErrorCorrectionCodePerBlock(143, 115, 14)],
            ],
            ErrorCorrectionLevel::MEDIUM->value => [
                [19, new ErrorCorrectionCodePerBlock(74, 46, 14)],
                [4, new ErrorCorrectionCodePerBlock(75, 47, 14)],
            ],
            ErrorCorrectionLevel::QUARTILE->value => [
                [28, new ErrorCorrectionCodePerBlock(50, 22, 14)],
                [6, new ErrorCorrectionCodePerBlock(51, 23, 14)],
            ],
            ErrorCorrectionLevel::HIGH->value => [
                [33, new ErrorCorrectionCodePerBlock(46, 16, 15)],
                [4, new ErrorCorrectionCodePerBlock(47, 17, 15)],
            ],
        ]);
    }
}
