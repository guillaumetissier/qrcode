<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V33CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V33CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 2611;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 2071,
        'M' => 1631,
        'Q' => 1171,
        'H' => 901,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 540,
        'M' => 980,
        'Q' => 1440,
        'H' => 1710,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V33CodewordBlocks();
    }
}
