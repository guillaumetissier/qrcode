<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Enums;

enum FunctionPatternType: string
{
    case HORIZONTAL_TIMING_PATTERNS = 'Horizontal timing pattens';
    case VERTICAL_TIMING_PATTERNS = 'Vertical timing pattens';
    case POSITION_DETECTION_PATTERNS = 'Position detection pattens';
    case ALIGNMENT_PATTERNS = 'Alignment pattens';

    /**
     * @return FunctionPatternType[]
     */
    public static function all(): array
    {
        return [
            self::HORIZONTAL_TIMING_PATTERNS,
            self::VERTICAL_TIMING_PATTERNS,
            self::POSITION_DETECTION_PATTERNS,
            self::ALIGNMENT_PATTERNS,
        ];
    }
}
