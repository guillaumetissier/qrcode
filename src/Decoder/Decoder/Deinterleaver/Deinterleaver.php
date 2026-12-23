<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder\Deinterleaver;

use Guillaumetissier\QrCode\Decoder\Decoder\DeinterleaverInterface;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;
use Guillaumetissier\QrCode\Spec\CodewordBlocks\CodewordBlocksFactory;
use Guillaumetissier\QrCode\Spec\CodewordBlocks\CodewordBlocksFactoryInterface;

/**
 * Reverse of the interleaving of ISO/IEC 18004:2015 §7.6 (DataAssembler): the symbol holds the first data codeword
 * of each block, then the second one…, then the error correction codewords in the same way. Blocks with one more
 * data codeword come last, so they are the only ones to have a codeword in the last data column.
 */
final class Deinterleaver implements DeinterleaverInterface
{
    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self(CodewordBlocksFactory::create(), $logger);
    }

    private function __construct(
        private readonly CodewordBlocksFactoryInterface $codewordBlocksFactory,
        private readonly ?IOLoggerInterface $logger = null
    ) {
    }

    private function __clone()
    {
    }

    public function deinterleave(array $codewords, Version $version, ErrorCorrectionLevel $errorCorrectionLevel): array
    {
        $numDataCodewords = [];
        $numEcCodewords = [];
        $blocks = $this->codewordBlocksFactory
            ->getCodewordBlocks($version)
            ->setErrorCorrectionLevel($errorCorrectionLevel)
            ->getBlocks();
        foreach ($blocks as [$numBlocks, $block]) {
            for ($i = 0; $i < $numBlocks; $i++) {
                $numDataCodewords[] = $block->numDataCodewords();
                $numEcCodewords[] = $block->numErrorCorrectionCodewords();
            }
        }

        $data = array_fill(0, count($numDataCodewords), []);
        $ec = array_fill(0, count($numEcCodewords), []);
        $index = 0;
        for ($column = 0; $column < max(0, ...$numDataCodewords); $column++) {
            foreach ($numDataCodewords as $block => $num) {
                if ($column < $num) {
                    $data[$block][] = $codewords[$index++] ?? 0;
                }
            }
        }
        for ($column = 0; $column < max(0, ...$numEcCodewords); $column++) {
            foreach ($numEcCodewords as $block => $num) {
                if ($column < $num) {
                    $ec[$block][] = $codewords[$index++] ?? 0;
                }
            }
        }

        $this->logger?->output(count($data) . ' blocks', ['class' => self::class]);

        return array_map(
            fn(array $blockData, array $blockEc, int $num): CodewordBlock => new CodewordBlock(
                [...$blockData, ...$blockEc],
                $num
            ),
            $data,
            $ec,
            $numEcCodewords
        );
    }
}
