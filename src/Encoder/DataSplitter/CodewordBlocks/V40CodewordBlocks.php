<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

/**
 * ISO/IEC 18004:2015 table 9
 */
final class V40CodewordBlocks extends BaseCodewordBlocks
{
    public function __construct()
    {
        parent::__construct([
            ErrorCorrectionLevel::LOW->value => [
                [19, new ErrorCorrectionCodePerBlock(148, 118, 15)],
                [6, new ErrorCorrectionCodePerBlock(149, 119, 15)],
            ],
            ErrorCorrectionLevel::MEDIUM->value => [
                [18, new ErrorCorrectionCodePerBlock(75, 47, 14)],
                [31, new ErrorCorrectionCodePerBlock(76, 48, 14)],
            ],
            ErrorCorrectionLevel::QUARTILE->value => [
                [34, new ErrorCorrectionCodePerBlock(54, 24, 15)],
                [34, new ErrorCorrectionCodePerBlock(55, 25, 15)],
            ],
            ErrorCorrectionLevel::HIGH->value => [
                [20, new ErrorCorrectionCodePerBlock(45, 15, 15)],
                [61, new ErrorCorrectionCodePerBlock(46, 16, 15)],
            ],
        ]);
    }
}
