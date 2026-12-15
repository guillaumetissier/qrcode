<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V26CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V26CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 1706;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 1370,
        'M' => 1062,
        'Q' => 754,
        'H' => 596,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 336,
        'M' => 644,
        'Q' => 952,
        'H' => 1110,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V26CodewordBlocks();
    }
}
