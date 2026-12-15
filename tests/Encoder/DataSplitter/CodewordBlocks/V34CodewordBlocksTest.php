<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V34CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V34CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 2761;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 2191,
        'M' => 1725,
        'Q' => 1231,
        'H' => 961,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 570,
        'M' => 1036,
        'Q' => 1530,
        'H' => 1800,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V34CodewordBlocks();
    }
}
