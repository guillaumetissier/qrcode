<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V29CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V29CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 2051;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 1631,
        'M' => 1267,
        'Q' => 911,
        'H' => 701,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 420,
        'M' => 784,
        'Q' => 1140,
        'H' => 1350,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V29CodewordBlocks();
    }
}
