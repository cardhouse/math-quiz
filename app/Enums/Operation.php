<?php

declare(strict_types=1);

namespace App\Enums;

enum Operation: string
{
    case Addition = 'addition';
    case Subtraction = 'subtraction';

    public function symbol(): string
    {
        return match ($this) {
            self::Addition => '+',
            self::Subtraction => '−',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Addition => 'Addition',
            self::Subtraction => 'Subtraction',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Addition => '100 addition problems in 5 minutes!',
            self::Subtraction => '100 subtraction problems in 5 minutes!',
        };
    }

    public function calculate(int $num1, int $num2): int
    {
        return match ($this) {
            self::Addition => $num1 + $num2,
            self::Subtraction => $num1 - $num2,
        };
    }

    /**
     * Adjust numbers for the operation to ensure valid answers
     * For subtraction, ensures num1 >= num2 to avoid negative results
     */
    public function adjustNumbers(int $num1, int $num2): array
    {
        if ($this === self::Subtraction && $num1 < $num2) {
            return [$num2, $num1];
        }

        return [$num1, $num2];
    }
}
