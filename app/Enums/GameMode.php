<?php

declare(strict_types=1);

namespace App\Enums;

enum GameMode: string
{
    case Classic = 'classic';
    case TimeAttack = 'time_attack';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Classic => 'Classic (5 min)',
            self::TimeAttack => 'Time Attack',
            self::Custom => 'Custom Time',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Classic => 'Complete 100 problems in 5 minutes',
            self::TimeAttack => 'Race to finish 100 problems with no time limit',
            self::Custom => 'Set your own time limit',
        };
    }

    /**
     * Get the time limit in seconds for this game mode
     * Returns 0 for Time Attack (no limit)
     */
    public function getTimeLimit(int $customSeconds = 300): int
    {
        return match ($this) {
            self::Classic => 300, // 5 minutes
            self::TimeAttack => 0, // No time limit
            self::Custom => $customSeconds,
        };
    }

    /**
     * Whether this mode has a countdown timer
     */
    public function hasCountdown(): bool
    {
        return $this !== self::TimeAttack;
    }
}
