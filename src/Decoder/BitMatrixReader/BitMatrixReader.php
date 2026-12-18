<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\BitMatrixReader;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Decoder\BitMatrixReader\DataCodewordReader\DataCodewordReader;
use Guillaumetissier\QrCode\Decoder\BitMatrixReader\FormatInfoReader\FormatInfoReader;
use Guillaumetissier\QrCode\Decoder\BitMatrixReader\VersionInfoReader\VersionInfoReader;
use Guillaumetissier\QrCode\Decoder\BitMatrixReaderInterface;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;
use Guillaumetissier\QrCode\Spec\CodewordBlocks\CodewordBlocksFactory;
use Guillaumetissier\QrCode\Spec\CodewordBlocks\CodewordBlocksFactoryInterface;

/**
 * Reads a symbol (the reverse of BitMatrixBuilder): version, format information (error correction level and mask),
 * then the codewords. The matrix holds the modules of the symbol (dark = 1), with or without its quiet zone.
 */
final class BitMatrixReader implements BitMatrixReaderInterface
{
    private const MIN_SIZE = 21;
    private const MAX_SIZE = 177;

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self(
            FormatInfoReader::create($logger),
            VersionInfoReader::create($logger),
            DataCodewordReader::create($logger),
            CodewordBlocksFactory::create(),
            $logger
        );
    }

    private function __construct(
        private readonly FormatInfoReaderInterface $formatInfoReader,
        private readonly VersionInfoReaderInterface $versionInfoReader,
        private readonly DataCodewordReaderInterface $dataCodewordReader,
        private readonly CodewordBlocksFactoryInterface $codewordBlocksFactory,
        private readonly ?IOLoggerInterface $logger = null
    ) {
    }

    private function __clone()
    {
    }

    public function read(BitMatrix $matrix): SymbolCodewords
    {
        $size = $matrix->size();
        if ($size < self::MIN_SIZE || $size > self::MAX_SIZE || ($size - self::MIN_SIZE) % 4 !== 0) {
            throw DecodingException::invalidSize($size);
        }

        $this->logger?->notice('------ Reading version information ------', ['class' => self::class]);
        $version = $this->versionInfoReader->read($matrix, Version::from(intdiv($size - self::MIN_SIZE, 4) + 1));

        $this->logger?->notice('------ Reading format information ------', ['class' => self::class]);
        [$errorCorrectionLevel, $mask] = $this->formatInfoReader->read($matrix, $version);

        $this->logger?->notice('------ Reading codewords ------', ['class' => self::class]);
        $numCodewords = 0;
        $blocks = $this->codewordBlocksFactory
            ->getCodewordBlocks($version)
            ->withErrorCorrectionLevel($errorCorrectionLevel)
            ->getBlocks();
        foreach ($blocks as [$numBlocks, $block]) {
            $numCodewords += $numBlocks * $block->totalNumCodewords();
        }
        $codewords = $this->dataCodewordReader->read($matrix, $version, $mask, $numCodewords);

        return new SymbolCodewords($version, $errorCorrectionLevel, $mask, $codewords);
    }
}
