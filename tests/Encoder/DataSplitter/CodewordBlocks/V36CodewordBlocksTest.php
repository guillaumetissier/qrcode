<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V36CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V36CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 3034;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 2434,
        'M' => 1914,
        'Q' => 1354,
        'H' => 1054,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 600,
        'M' => 1120,
        'Q' => 1680,
        'H' => 1980,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V36CodewordBlocks();
    }
}
