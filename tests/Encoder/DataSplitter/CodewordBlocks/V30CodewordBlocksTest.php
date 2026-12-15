<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V30CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V30CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 2185;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 1735,
        'M' => 1373,
        'Q' => 985,
        'H' => 745,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 450,
        'M' => 812,
        'Q' => 1200,
        'H' => 1440,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V30CodewordBlocks();
    }
}
