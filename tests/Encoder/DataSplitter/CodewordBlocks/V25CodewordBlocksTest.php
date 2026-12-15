<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V25CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V25CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 1588;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 1276,
        'M' => 1000,
        'Q' => 718,
        'H' => 538,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 312,
        'M' => 588,
        'Q' => 870,
        'H' => 1050,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V25CodewordBlocks();
    }
}
