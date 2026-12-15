<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V35CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V35CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 2876;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 2306,
        'M' => 1812,
        'Q' => 1286,
        'H' => 986,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 570,
        'M' => 1064,
        'Q' => 1590,
        'H' => 1890,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V35CodewordBlocks();
    }
}
