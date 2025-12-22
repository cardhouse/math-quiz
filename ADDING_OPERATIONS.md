# Adding New Math Operations

This guide explains how to extend the Math Quiz application with additional operation types (e.g., multiplication, division).

## Overview

The application uses an **enum-based architecture** for operations, making it clean, type-safe, and easy to extend. All operation logic is centralized in the `Operation` enum.

## Architecture

Operations are defined as an enum (`App\Enums\Operation`) with methods for:

- **symbol()**: The visual character (e.g., `+`, `−`, `×`, `÷`)
- **label()**: Human-readable name (e.g., "Addition", "Subtraction")
- **description()**: Text shown on the start screen
- **calculate()**: How to compute the correct answer
- **adjustNumbers()**: Pre-process numbers to ensure valid answers (e.g., no negatives for subtraction)

## Steps to Add a New Operation

### 1. Add the Enum Case

**File**: `app/Enums/Operation.php`

Add your new operation case:

```php
enum Operation: string
{
    case Addition = 'addition';
    case Subtraction = 'subtraction';
    case Multiplication = 'multiplication';  // ← Add this
}
```

### 2. Add the Symbol

Update the `symbol()` method:

```php
public function symbol(): string
{
    return match ($this) {
        self::Addition => '+',
        self::Subtraction => '−',
        self::Multiplication => '×',  // ← Add this
    };
}
```

### 3. Add the Label

Update the `label()` method:

```php
public function label(): string
{
    return match ($this) {
        self::Addition => 'Addition',
        self::Subtraction => 'Subtraction',
        self::Multiplication => 'Multiplication',  // ← Add this
    };
}
```

### 4. Add the Description

Update the `description()` method:

```php
public function description(): string
{
    return match ($this) {
        self::Addition => '100 addition problems in 5 minutes!',
        self::Subtraction => '100 subtraction problems in 5 minutes!',
        self::Multiplication => '100 multiplication problems in 5 minutes!',  // ← Add this
    };
}
```

### 5. Add the Calculation Logic

Update the `calculate()` method:

```php
public function calculate(int $num1, int $num2): int
{
    return match ($this) {
        self::Addition => $num1 + $num2,
        self::Subtraction => $num1 - $num2,
        self::Multiplication => $num1 * $num2,  // ← Add this
    };
}
```

### 6. Add Number Adjustment Logic (If Needed)

If your operation has special requirements for question generation, update the `adjustNumbers()` method:

```php
public function adjustNumbers(int $num1, int $num2): array
{
    // For subtraction, ensure num1 >= num2 to avoid negative results
    if ($this === self::Subtraction && $num1 < $num2) {
        return [$num2, $num1];
    }

    // For division, ensure num1 is divisible by num2
    if ($this === self::Division && $num2 !== 0) {
        // Generate num2 first, then multiply to get num1
        $quotient = random_int(1, 9);
        return [$num2 * $quotient, $num2];
    }

    return [$num1, $num2];
}
```

**Note**: If you need more control over number generation for your operation, you can modify the `generateQuestions()` method in `resources/views/livewire/quiz.blade.php`.

### 7. Update Tests

Add test cases for your new operation in `tests/Feature/QuizTest.php`:

```php
test('multiplication quiz can be selected', function () {
    Volt::test('quiz')
        ->call('setOperation', 'multiplication')
        ->assertSet('operation', Operation::Multiplication);
});

test('multiplication quiz calculates correct answers', function () {
    $component = Volt::test('quiz')
        ->call('setOperation', 'multiplication')
        ->call('startQuiz');

    $questions = $component->get('questions');
    $firstQuestion = $questions[0];
    $correctAnswer = $firstQuestion['num1'] * $firstQuestion['num2'];

    $component
        ->call('submitAnswer', (string) $correctAnswer)
        ->assertSet('correctCount', 1)
        ->assertSet('currentQuestion', 1);
});

test('operation type is saved with quiz result for multiplication', function () {
    $component = Volt::test('quiz')
        ->call('setOperation', 'multiplication')
        ->call('startQuiz');

    $questions = $component->get('questions');
    $answer = $questions[0]['num1'] * $questions[0]['num2'];
    $component->call('submitAnswer', (string) $answer);
    $component->call('timeUp');

    $this->assertDatabaseHas('quiz_results', [
        'operation' => 'multiplication',
    ]);
});
```

## Complete Example: Adding Multiplication

Here's a complete checklist for adding multiplication:

**File**: `app/Enums/Operation.php`

```php
enum Operation: string
{
    case Addition = 'addition';
    case Subtraction = 'subtraction';
    case Multiplication = 'multiplication';

    public function symbol(): string
    {
        return match ($this) {
            self::Addition => '+',
            self::Subtraction => '−',
            self::Multiplication => '×',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Addition => 'Addition',
            self::Subtraction => 'Subtraction',
            self::Multiplication => 'Multiplication',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Addition => '100 addition problems in 5 minutes!',
            self::Subtraction => '100 subtraction problems in 5 minutes!',
            self::Multiplication => '100 multiplication problems in 5 minutes!',
        };
    }

    public function calculate(int $num1, int $num2): int
    {
        return match ($this) {
            self::Addition => $num1 + $num2,
            self::Subtraction => $num1 - $num2,
            self::Multiplication => $num1 * $num2,
        };
    }

    public function adjustNumbers(int $num1, int $num2): array
    {
        if ($this === self::Subtraction && $num1 < $num2) {
            return [$num2, $num1];
        }

        return [$num1, $num2];
    }
}
```

That's it! The UI, database, and all other components automatically work with the new operation.

## What Happens Automatically

Once you add an operation to the enum, the following happens automatically:

✅ **Operation selector buttons** appear on the start screen
✅ **Correct symbol** displays during the quiz
✅ **Operation is saved** to the database with results
✅ **Records page** shows the operation type
✅ **Best times** are filtered by operation
✅ **Wrong answers** display the correct operator

## Tips

1. **Symbol Selection**: Use proper mathematical symbols (−, ×, ÷) rather than keyboard alternatives (-, *, /)
2. **Answer Validation**: Ensure answers are always integers. For division, make sure num1 is evenly divisible by num2
3. **Testing**: Test edge cases (0, 1, 9) for your operation
4. **Answer Range**: Keep answers within reasonable bounds (0-81 for single digits)

## Files Modified Summary

When adding a new operation, you'll typically modify:

1. `app/Enums/Operation.php` (5 methods - add one case to each)
2. `tests/Feature/QuizTest.php` (add tests)

That's it! The enum-based architecture means:
- No changes needed to UI components
- No changes needed to database queries
- No changes needed to the quiz logic
- Everything is automatically type-safe and validated

## Example: Adding Division

```php
// app/Enums/Operation.php
case Division = 'division';

// In symbol()
self::Division => '÷',

// In label()
self::Division => 'Division',

// In description()
self::Division => '100 division problems in 5 minutes!',

// In calculate()
self::Division => (int)($num1 / $num2),

// In adjustNumbers()
if ($this === self::Division && $num2 !== 0) {
    $quotient = random_int(1, 9);
    return [$num2 * $quotient, $num2];
}
```

The division example shows how to ensure answers are always whole numbers by generating the dividend as a multiple of the divisor.
