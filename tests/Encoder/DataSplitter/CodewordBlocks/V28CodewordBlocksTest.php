<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V28CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V28CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 1921;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 1531,
        'M' => 1193,
        'Q' => 871,
        'H' => 661,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 390,
        'M' => 728,
        'Q' => 1050,
        'H' => 1260,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V28CodewordBlocks();
    }
}
