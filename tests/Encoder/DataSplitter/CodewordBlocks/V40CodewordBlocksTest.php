<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V40CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V40CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 3706;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 2956,
        'M' => 2334,
        'Q' => 1666,
        'H' => 1276,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 750,
        'M' => 1372,
        'Q' => 2040,
        'H' => 2430,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V40CodewordBlocks();
    }
}
