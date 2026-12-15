<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

/**
 * ISO/IEC 18004:2015 table 9
 */
final class V38CodewordBlocks extends BaseCodewordBlocks
{
    public function __construct()
    {
        parent::__construct([
            ErrorCorrectionLevel::LOW->value => [
                [4, new ErrorCorrectionCodePerBlock(152, 122, 15)],
                [18, new ErrorCorrectionCodePerBlock(153, 123, 15)],
            ],
            ErrorCorrectionLevel::MEDIUM->value => [
                [13, new ErrorCorrectionCodePerBlock(74, 46, 14)],
                [32, new ErrorCorrectionCodePerBlock(75, 47, 14)],
            ],
            ErrorCorrectionLevel::QUARTILE->value => [
                [48, new ErrorCorrectionCodePerBlock(54, 24, 15)],
                [14, new ErrorCorrectionCodePerBlock(55, 25, 15)],
            ],
            ErrorCorrectionLevel::HIGH->value => [
                [42, new ErrorCorrectionCodePerBlock(45, 15, 15)],
                [32, new ErrorCorrectionCodePerBlock(46, 16, 15)],
            ],
        ]);
    }
}
