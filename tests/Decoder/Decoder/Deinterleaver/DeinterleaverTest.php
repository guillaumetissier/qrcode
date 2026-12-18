<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\Decoder\Deinterleaver;

use Guillaumetissier\BitString\BitStringImmutable;
use Guillaumetissier\QrCode\Decoder\Decoder\Deinterleaver\CodewordBlock;
use Guillaumetissier\QrCode\Decoder\Decoder\Deinterleaver\Deinterleaver;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Generator\Encoder\DataAssembler\DataAssembler;
use Guillaumetissier\QrCode\Generator\Encoder\DataSplitter\DataBlock;
use Guillaumetissier\QrCode\Spec\CodewordBlocks\CodewordBlocksFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DeinterleaverTest extends TestCase
{
    /**
     * Blocks interleaved by the generator's DataAssembler are found back.
     */
    #[DataProvider('dataDeinterleave')]
    public function testDeinterleave(Version $version, ErrorCorrectionLevel $errorCorrectionLevel): void
    {
        $blocks = CodewordBlocksFactory::create()
            ->getCodewordBlocks($version)
            ->withErrorCorrectionLevel($errorCorrectionLevel)
            ->getBlocks();

        $value = 0;
        $dataBlocks = [];
        $ecBlocks = [];
        $expected = [];
        foreach ($blocks as [$numBlocks, $block]) {
            for ($i = 0; $i < $numBlocks; $i++) {
                $data = self::codewords($value, $block->numDataCodewords());
                $ec = self::codewords($value, $block->numErrorCorrectionCodewords());
                $dataBlocks[] = new DataBlock(self::toBitString($data), $block->numErrorCorrectionCodewords());
                $ecBlocks[] = self::toBitString($ec);
                $expected[] = new CodewordBlock([...$data, ...$ec], $block->numErrorCorrectionCodewords());
            }
        }
        $interleaved = array_map(
            fn(string $codeword): int => (int) bindec($codeword),
            str_split(DataAssembler::create()->assemble($dataBlocks, $ecBlocks)->toString(), 8)
        );

        $this->assertEquals(
            $expected,
            Deinterleaver::create()->deinterleave($interleaved, $version, $errorCorrectionLevel)
        );
    }

    /**
     * @return array<string, array{Version, ErrorCorrectionLevel}>
     */
    public static function dataDeinterleave(): array
    {
        return [
            '1-M: one block' => [Version::V01, ErrorCorrectionLevel::MEDIUM],
            '5-Q: 2 blocks of 15 and 2 blocks of 16 data codewords' => [Version::V05, ErrorCorrectionLevel::QUARTILE],
            '40-H: 20 blocks of 15 and 61 blocks of 16 data codewords' => [Version::V40, ErrorCorrectionLevel::HIGH],
        ];
    }

    /**
     * @return list<int> $count distinct codewords
     */
    private static function codewords(int &$value, int $count): array
    {
        $codewords = [];
        for ($i = 0; $i < $count; $i++) {
            $codewords[] = $value++ % 256;
        }

        return $codewords;
    }

    /**
     * @param list<int> $codewords
     */
    private static function toBitString(array $codewords): BitStringImmutable
    {
        return BitStringImmutable::fromString(
            implode('', array_map(fn(int $codeword): string => sprintf('%08b', $codeword), $codewords))
        );
    }
}
