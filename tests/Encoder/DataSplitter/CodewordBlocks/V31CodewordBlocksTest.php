<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V31CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V31CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 2323;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 1843,
        'M' => 1455,
        'Q' => 1033,
        'H' => 793,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 480,
        'M' => 868,
        'Q' => 1290,
        'H' => 1530,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V31CodewordBlocks();
    }
}
