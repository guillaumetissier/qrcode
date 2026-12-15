<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V23CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V23CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 1364;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 1094,
        'M' => 860,
        'Q' => 614,
        'H' => 464,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 270,
        'M' => 504,
        'Q' => 750,
        'H' => 900,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V23CodewordBlocks();
    }
}
