<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\BitMatrixReader\DataCodewordReader;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Decoder\BitMatrixReader\DataCodewordReaderInterface;
use Guillaumetissier\QrCode\Enums\Mask;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;
use Guillaumetissier\QrCode\Spec\DataCodewordPositions\DataCodewordPositions;
use Guillaumetissier\QrCode\Spec\DataCodewordPositions\DataCodewordPositionsInterface;
use Guillaumetissier\QrCode\Spec\Masker\MaskerFactory;
use Guillaumetissier\QrCode\Spec\Masker\MaskerFactoryInterface;
use Guillaumetissier\QrCode\Spec\NonDataPositions;

/**
 * Removes the mask (applying it again: it is a XOR) and reads the codewords along the path of ISO/IEC 18004:2015
 * §7.7.3, the one the generator places them on, skipping the function patterns and information modules.
 */
final class DataCodewordReader implements DataCodewordReaderInterface
{
    private const BITS_PER_CODEWORD = 8;

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self(DataCodewordPositions::create(), MaskerFactory::create(), $logger);
    }

    private function __construct(
        private readonly DataCodewordPositionsInterface $dataCodewordPositions,
        private readonly MaskerFactoryInterface $maskerFactory,
        private readonly ?IOLoggerInterface $logger = null
    ) {
    }

    private function __clone()
    {
    }

    public function read(BitMatrix $matrix, Version $version, Mask $mask, int $numCodewords): array
    {
        $nonDataPositions = NonDataPositions::forVersion($version);
        $unmaskedMatrix = $this->maskerFactory
            ->createMasker($mask)
            ->withFunctionPatternPositions($nonDataPositions)
            ->mask($matrix);

        $bits = '';
        $numBits = $numCodewords * self::BITS_PER_CODEWORD;
        foreach ($this->dataCodewordPositions->withSize($version->size())->positions() as $position) {
            if (strlen($bits) === $numBits) {
                break;
            }
            if (!$nonDataPositions->isAFunctionPatternPosition($position)) {
                $bits .= $unmaskedMatrix->value($position->row(), $position->col()) === 1 ? '1' : '0';
            }
        }

        $codewords = array_map(
            fn(string $codeword): int => (int) bindec($codeword),
            str_split($bits, self::BITS_PER_CODEWORD)
        );
        $this->logger?->output(count($codewords) . ' codewords read', ['class' => self::class]);

        return $codewords;
    }
}
