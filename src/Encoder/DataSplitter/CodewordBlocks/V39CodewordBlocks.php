<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

/**
 * ISO/IEC 18004:2015 table 9
 */
final class V39CodewordBlocks extends BaseCodewordBlocks
{
    public function __construct()
    {
        parent::__construct([
            ErrorCorrectionLevel::LOW->value => [
                [20, new ErrorCorrectionCodePerBlock(147, 117, 15)],
                [4, new ErrorCorrectionCodePerBlock(148, 118, 15)],
            ],
            ErrorCorrectionLevel::MEDIUM->value => [
                [40, new ErrorCorrectionCodePerBlock(75, 47, 14)],
                [7, new ErrorCorrectionCodePerBlock(76, 48, 14)],
            ],
            ErrorCorrectionLevel::QUARTILE->value => [
                [43, new ErrorCorrectionCodePerBlock(54, 24, 15)],
                [22, new ErrorCorrectionCodePerBlock(55, 25, 15)],
            ],
            ErrorCorrectionLevel::HIGH->value => [
                [10, new ErrorCorrectionCodePerBlock(45, 15, 15)],
                [67, new ErrorCorrectionCodePerBlock(46, 16, 15)],
            ],
        ]);
    }
}
