<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder;

use Guillaumetissier\QrCode\BitString\CharCountIndicator;
use Guillaumetissier\QrCode\Decoder\Decoder\DataDecoderInterface;
use Guillaumetissier\QrCode\Decoder\Decoder\DataDecoder\ModeDecoder\ModeDecoderFactory;
use Guillaumetissier\QrCode\Decoder\Decoder\ModeDecoderFactoryInterface;
use Guillaumetissier\QrCode\Enums\Mode;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;

/**
 * Reverse of DataEncoder: the data bit stream is a sequence of segments, each one made of a mode indicator,
 * a character count indicator and the characters (ISO/IEC 18004:2015 §7.4), ended by the terminator 0000 or by
 * the end of the data; the padding that follows is ignored.
 */
final class DataDecoder implements DataDecoderInterface
{
    private const MODE_INDICATOR_LENGTH = 4;
    private const TERMINATOR = '0000';
    private const ECI = '0111';
    private const MODES = ['0001' => Mode::NUMERIC, '0010' => Mode::ALPHANUMERIC, '0100' => Mode::BYTE];
    /** Kanji, structured append, FNC1 in first and second position */
    private const UNSUPPORTED_MODES = ['1000', '0011', '0101', '1001'];

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self(ModeDecoderFactory::create(), $logger);
    }

    private function __construct(
        private readonly ModeDecoderFactoryInterface $modeDecoderFactory,
        private readonly ?IOLoggerInterface $logger = null
    ) {
    }

    private function __clone()
    {
    }

    public function decode(array $dataCodewords, Version $version): string
    {
        $reader = new BitReader(implode('', array_map(fn(int $c): string => sprintf('%08b', $c), $dataCodewords)));
        $text = '';
        $eci = null;
        // consecutive byte mode segments are converted together: a character may be split between two segments
        $bytes = '';

        while ($reader->remaining() >= self::MODE_INDICATOR_LENGTH) {
            $modeIndicator = $reader->readBits(self::MODE_INDICATOR_LENGTH);
            if ($modeIndicator === self::TERMINATOR) {
                break;
            }
            if ($modeIndicator === self::ECI) {
                $text .= ByteCharset::toUtf8($bytes, $eci);
                $bytes = '';
                $eci = $this->readEciDesignator($reader);
                $this->logger?->info("ECI $eci", ['class' => self::class]);
                continue;
            }
            if (in_array($modeIndicator, self::UNSUPPORTED_MODES, true)) {
                throw DecodingException::unsupportedMode($modeIndicator);
            }
            $mode = self::MODES[$modeIndicator] ?? throw DecodingException::invalidMode($modeIndicator);

            $count = $reader->readInt(CharCountIndicator::bitLength($mode, $version));
            $characters = $this->modeDecoderFactory->createModeDecoder($mode)->decode($reader, $count);
            $this->logger?->info("{$mode->value} segment of $count characters", ['class' => self::class]);

            if ($mode === Mode::BYTE) {
                $bytes .= $characters;
            } else {
                $text .= ByteCharset::toUtf8($bytes, $eci) . $characters;
                $bytes = '';
            }
        }

        return $text . ByteCharset::toUtf8($bytes, $eci);
    }

    /**
     * ISO/IEC 18004:2015 §7.4.2.2: the ECI designator is 1, 2 or 3 bytes long, announced by its first bits
     * (0, 10 or 110).
     *
     * @throws DecodingException
     */
    private function readEciDesignator(BitReader $reader): int
    {
        return match (true) {
            $reader->readBits(1) === '0' => $reader->readInt(7),
            $reader->readBits(1) === '0' => $reader->readInt(14),
            $reader->readBits(1) === '0' => $reader->readInt(21),
            default => throw DecodingException::invalidEciDesignator(),
        };
    }
}
