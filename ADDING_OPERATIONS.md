# Adding New Math Operations

This guide explains how to extend the Math Quiz application with additional operation types (e.g., multiplication, division).

## Overview

The application is designed with extensibility in mind. Adding a new operation type requires updates to several key files, but the process is straightforward and follows a consistent pattern.

## Architecture

The operation system is centralized in the quiz component (`resources/views/livewire/quiz.blade.php`). Each operation has:

- **Symbol**: The visual character (e.g., `+`, `−`, `×`, `÷`)
- **Label**: Human-readable name (e.g., "Addition", "Subtraction")
- **Description**: Text shown on the start screen
- **Calculation logic**: How to compute the correct answer

## Steps to Add a New Operation

### 1. Update the Operations Configuration

**File**: `resources/views/livewire/quiz.blade.php`

**Location**: Inside the `getOperationsConfig()` method (around line 36)

Add your new operation to the array:

```php
public function getOperationsConfig(): array
{
    return [
        'addition' => [
            'symbol' => '+',
            'label' => 'Addition',
            'description' => '100 addition problems in 5 minutes!',
        ],
        'subtraction' => [
            'symbol' => '−',
            'label' => 'Subtraction',
            'description' => '100 subtraction problems in 5 minutes!',
        ],
        'multiplication' => [  // ← Add this
            'symbol' => '×',
            'label' => 'Multiplication',
            'description' => '100 multiplication problems in 5 minutes!',
        ],
    ];
}
```

### 2. Add Calculation Logic

**File**: `resources/views/livewire/quiz.blade.php`

**Location**: Inside the `calculateAnswer()` method (around line 65)

Add a case for your operation:

```php
public function calculateAnswer(int $num1, int $num2): int
{
    return match ($this->operation) {
        'subtraction' => $num1 - $num2,
        'multiplication' => $num1 * $num2,  // ← Add this
        default => $num1 + $num2,
    };
}
```

### 3. Handle Special Question Generation (Optional)

**File**: `resources/views/livewire/quiz.blade.php`

**Location**: Inside the `generateQuestions()` method (around line 89)

If your operation has special requirements for number generation, add logic here:

```php
public function generateQuestions(): void
{
    $this->questions = [];
    for ($i = 0; $i < $this->totalQuestions; $i++) {
        $num1 = random_int(0, 9);
        $num2 = random_int(0, 9);

        // For subtraction, ensure num1 >= num2 to avoid negative answers
        if ($this->operation === 'subtraction' && $num1 < $num2) {
            [$num1, $num2] = [$num2, $num1];
        }

        // For division, ensure num1 is divisible by num2 (optional)
        if ($this->operation === 'division') {
            // Generate num2 first, then multiply to get num1
            $num2 = random_int(1, 9); // Avoid division by zero
            $quotient = random_int(1, 9);
            $num1 = $num2 * $quotient;
        }

        $this->questions[] = [
            'num1' => $num1,
            'num2' => $num2,
            'userAnswer' => null,
            'correct' => null,
        ];
    }
}
```

### 4. Update the Records Display

**File**: `resources/views/livewire/records.blade.php`

**Location**: Two places - best times section (line 85) and table section (line 133)

Add your operation symbol to the match statements:

```php
@php
    $opSymbol = match($result->operation ?? 'addition') {
        'subtraction' => '−',
        'multiplication' => '×',  // ← Add this
        'division' => '÷',        // ← Add this
        default => '+',
    };
@endphp
```

And for the label:

```php
@php
    $opLabel = match($result->operation ?? 'addition') {
        'subtraction' => 'Subtraction',
        'multiplication' => 'Multiplication',  // ← Add this
        'division' => 'Division',              // ← Add this
        default => 'Addition',
    };
@endphp
```

### 5. Update Factory (Optional)

**File**: `database/factories/QuizResultFactory.php`

**Location**: In the `definition()` method (around line 24)

Add your operation to the random selection:

```php
'operation' => fake()->randomElement([
    'addition',
    'subtraction',
    'multiplication',  // ← Add this
    'division'         // ← Add this
]),
```

### 6. Update Tests

Add test cases for your new operation in:
- `tests/Feature/QuizTest.php`

Example test for multiplication:

```php
test('multiplication quiz generates correct answers', function () {
    Livewire::test(Quiz::class)
        ->call('setOperation', 'multiplication')
        ->call('startQuiz');

    $component = Livewire::test(Quiz::class);
    $question = $component->questions[0];
    $correctAnswer = $question['num1'] * $question['num2'];

    $component->call('submitAnswer', (string) $correctAnswer)
        ->assertSet('correctCount', 1);
});
```

## Complete Example: Adding Multiplication

Here's a complete checklist for adding multiplication:

- [ ] Add to `getOperationsConfig()` with symbol `×`
- [ ] Add to `calculateAnswer()` with logic `$num1 * $num2`
- [ ] (Optional) Add special generation logic in `generateQuestions()`
- [ ] Update both match statements in `records.blade.php`
- [ ] Add to factory's random element array
- [ ] Write tests for multiplication quiz
- [ ] Run Pint: `vendor/bin/pint --dirty`
- [ ] Test manually in browser
- [ ] Commit changes

## Tips

1. **Symbol Selection**: Use proper mathematical symbols (−, ×, ÷) rather than keyboard alternatives (-, *, /)
2. **Answer Validation**: Ensure answers are always integers. For division, make sure num1 is evenly divisible by num2
3. **Difficulty**: Keep operations appropriate for the 5-minute, 100-question format
4. **Testing**: Always test edge cases (0, 1, 9) for your operation

## Files Modified Summary

When adding a new operation, you'll typically modify:

1. `resources/views/livewire/quiz.blade.php` (3 methods)
2. `resources/views/livewire/records.blade.php` (2 match statements)
3. `database/factories/QuizResultFactory.php` (optional)
4. `tests/Feature/QuizTest.php` (add tests)

That's it! The system handles the rest automatically, including:
- Displaying the operation selector on the start screen
- Showing the correct symbol during the quiz
- Saving results to the database
- Filtering best times by operation
- Displaying operation type in records
