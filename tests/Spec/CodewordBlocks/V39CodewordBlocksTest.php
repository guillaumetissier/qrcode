<?php

namespace Guillaumetissier\QrCode\Tests\Spec\CodewordBlocks;

use Guillaumetissier\QrCode\Spec\CodewordBlocks\V39CodewordBlocks;

/**
 * ISO/IEC 18004:2015 table 9
 */
class V39CodewordBlocksTest extends CodewordBlocksTestCase
{
    protected static int $TotalNumberOfCodewords = 3532;

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfDataCodewords = [
        'L' => 2812,
        'M' => 2216,
        'Q' => 1582,
        'H' => 1222,
    ];

    /**
     * @var array<string, int>
     */
    protected static array $TotalNumberOfErrorCorrectionCodewords = [
        'L' => 720,
        'M' => 1316,
        'Q' => 1950,
        'H' => 2310,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->codewordBlocks = new V39CodewordBlocks();
    }
}
