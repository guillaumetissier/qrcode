<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V32CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V32CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 2465;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 1955,
        'M' => 1541,
        'Q' => 1115,
        'H' => 845,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 510,
        'M' => 924,
        'Q' => 1350,
        'H' => 1620,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V32CodewordBlocks();
    }
}
