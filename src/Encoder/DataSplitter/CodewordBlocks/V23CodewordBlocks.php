<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

/**
 * ISO/IEC 18004:2015 table 9
 */
final class V23CodewordBlocks extends BaseCodewordBlocks
{
    public function __construct()
    {
        parent::__construct([
            ErrorCorrectionLevel::LOW->value => [
                [4, new ErrorCorrectionCodePerBlock(151, 121, 15)],
                [5, new ErrorCorrectionCodePerBlock(152, 122, 15)],
            ],
            ErrorCorrectionLevel::MEDIUM->value => [
                [4, new ErrorCorrectionCodePerBlock(75, 47, 14)],
                [14, new ErrorCorrectionCodePerBlock(76, 48, 14)],
            ],
            ErrorCorrectionLevel::QUARTILE->value => [
                [11, new ErrorCorrectionCodePerBlock(54, 24, 15)],
                [14, new ErrorCorrectionCodePerBlock(55, 25, 15)],
            ],
            ErrorCorrectionLevel::HIGH->value => [
                [16, new ErrorCorrectionCodePerBlock(45, 15, 15)],
                [14, new ErrorCorrectionCodePerBlock(46, 16, 15)],
            ],
        ]);
    }
}
