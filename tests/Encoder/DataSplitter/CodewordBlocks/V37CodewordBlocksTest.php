<?php

namespace Guillaumetissier\QrCode\Tests\Encoder\DataSplitter\CodewordBlocks;

use Guillaumetissier\QrCode\Encoder\DataSplitter\CodewordBlocks\V37CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V37CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 3196;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 2566,
        'M' => 1992,
        'Q' => 1426,
        'H' => 1096,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 630,
        'M' => 1204,
        'Q' => 1770,
        'H' => 2100,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V37CodewordBlocks();
    }
}
