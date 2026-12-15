<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V24CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V24CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 1474;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 1174,
        'M' => 914,
        'Q' => 664,
        'H' => 514,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 300,
        'M' => 560,
        'Q' => 810,
        'H' => 960,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V24CodewordBlocks();
    }
}
