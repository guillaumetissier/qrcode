<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V27CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V27CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 1828;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 1468,
        'M' => 1128,
        'Q' => 808,
        'H' => 628,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 360,
        'M' => 700,
        'Q' => 1020,
        'H' => 1200,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V27CodewordBlocks();
    }
}
