<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Spec;

use Generator;
use Guillaumetissier\QrCode\Common\Position;
use Guillaumetissier\QrCode\Enums\FunctionPatternType;
use Guillaumetissier\QrCode\Enums\InformationModule;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Spec\FunctionPatternPositions\PatternPositionsFactory;
use Guillaumetissier\QrCode\Spec\InfoModulePositions\InfoModulePositionFactory;

final class NonDataPositions implements NonDataPositionsInterface
{
    /** half width of a finder pattern with its separator (9×9 modules, clipped by the edges of the symbol) */
    private const FINDER_PATTERN_HALF_WIDTH = 4;

    /** half width of an alignment pattern (5×5 modules) */
    private const ALIGNMENT_PATTERN_HALF_WIDTH = 2;

    public static function empty(): self
    {
        return new self();
    }

    /**
     * @param list<Position> $positions
     * @return self
     */
    public static function fromArray(array $positions): self
    {
        return (new self())->addPositions((fn(): Generator => yield from $positions)());
    }

    /**
     * Positions of all the modules of a symbol that do not hold data: function patterns (finder patterns and their
     * separators, timing patterns, alignment patterns), format and version information, and dark module.
     *
     * @throws MissingInfoException
     */
    public static function forVersion(Version $version): self
    {
        $nonDataPositions = new self();
        $size = $version->size();
        $patternPositionsFactory = PatternPositionsFactory::create();

        foreach (FunctionPatternType::all() as $patternType) {
            $positions = $patternPositionsFactory
                ->createPatternPositions($patternType)
                ->withVersion($version)
                ->positions();
            $halfWidth = match ($patternType) {
                FunctionPatternType::POSITION_DETECTION_PATTERNS => self::FINDER_PATTERN_HALF_WIDTH,
                FunctionPatternType::ALIGNMENT_PATTERNS => self::ALIGNMENT_PATTERN_HALF_WIDTH,
                FunctionPatternType::HORIZONTAL_TIMING_PATTERNS,
                FunctionPatternType::VERTICAL_TIMING_PATTERNS => 0,
            };
            foreach ($positions as $center) {
                $nonDataPositions->addSquare($center, $halfWidth, $size);
            }
        }

        $infoModulePositionFactory = InfoModulePositionFactory::create();
        foreach (InformationModule::all() as $infoModule) {
            $nonDataPositions->addPositions(
                $infoModulePositionFactory->createInfoModulePositions($infoModule, $version)?->positions()
            );
        }

        return $nonDataPositions;
    }

    /**
     * @param array<int, true> $positions keys: Position::toInt()
     */
    private function __construct(private array $positions = [])
    {
    }

    private function __clone()
    {
    }

    public function addPosition(Position $position): self
    {
        $this->positions[$position->toInt()] = true;

        return $this;
    }

    /**
     * @param Generator<Position>|null $positions
     * @return self
     */
    public function addPositions(?Generator $positions): self
    {
        if ($positions !== null) {
            foreach ($positions as $position) {
                $this->addPosition($position);
            }
        }

        return $this;
    }

    public function isAFunctionPatternPosition(Position $position): bool
    {
        return isset($this->positions[$position->toInt()]);
    }

    public function count(): int
    {
        return count($this->positions);
    }

    private function addSquare(Position $center, int $halfWidth, int $size): void
    {
        for ($row = $center->row() - $halfWidth; $row <= $center->row() + $halfWidth; $row++) {
            for ($col = $center->col() - $halfWidth; $col <= $center->col() + $halfWidth; $col++) {
                if ($row >= 0 && $col >= 0 && $row < $size && $col < $size) {
                    $this->addPosition(Position::fromTopLeft($col, $row));
                }
            }
        }
    }
}
