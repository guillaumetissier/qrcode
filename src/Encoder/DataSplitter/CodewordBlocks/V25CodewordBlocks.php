<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

/**
 * ISO/IEC 18004:2015 table 9
 */
final class V25CodewordBlocks extends BaseCodewordBlocks
{
    public function __construct()
    {
        parent::__construct([
            ErrorCorrectionLevel::LOW->value => [
                [8, new ErrorCorrectionCodePerBlock(132, 106, 13)],
                [4, new ErrorCorrectionCodePerBlock(133, 107, 13)],
            ],
            ErrorCorrectionLevel::MEDIUM->value => [
                [8, new ErrorCorrectionCodePerBlock(75, 47, 14)],
                [13, new ErrorCorrectionCodePerBlock(76, 48, 14)],
            ],
            ErrorCorrectionLevel::QUARTILE->value => [
                [7, new ErrorCorrectionCodePerBlock(54, 24, 15)],
                [22, new ErrorCorrectionCodePerBlock(55, 25, 15)],
            ],
            ErrorCorrectionLevel::HIGH->value => [
                [22, new ErrorCorrectionCodePerBlock(45, 15, 15)],
                [13, new ErrorCorrectionCodePerBlock(46, 16, 15)],
            ],
        ]);
    }
}
