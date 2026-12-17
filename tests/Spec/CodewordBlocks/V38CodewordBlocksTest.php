<?php

namespace Guillaumetissier\QrCode\Tests\Spec\CodewordBlocks;

use Guillaumetissier\QrCode\Spec\CodewordBlocks\V38CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V38CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 3362;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 2702,
        'M' => 2102,
        'Q' => 1502,
        'H' => 1142,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 660,
        'M' => 1260,
        'Q' => 1860,
        'H' => 2220,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V38CodewordBlocks();
    }
}
