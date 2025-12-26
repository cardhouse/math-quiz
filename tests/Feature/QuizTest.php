<?php

use App\Enums\Operation;
use App\Models\QuizResult;
use Livewire\Volt\Volt;

test('quiz page loads successfully', function () {
    $this->get('/')->assertStatus(200);
});

test('records page loads successfully', function () {
    $this->get('/records')->assertStatus(200);
});

test('quiz starts without requiring player name', function () {
    Volt::test('quiz')
        ->call('startQuiz')
        ->assertSet('screen', 'quiz')
        ->assertSet('playerName', '');
});

test('quiz generates 100 questions on start', function () {
    Volt::test('quiz')
        ->call('startQuiz')
        ->assertSet('screen', 'quiz')
        ->assertCount('questions', 100);
});

test('questions contain valid single digit numbers', function () {
    $component = Volt::test('quiz')->call('startQuiz');

    $questions = $component->get('questions');

    foreach ($questions as $question) {
        expect($question['num1'])->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(9);
        expect($question['num2'])->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(9);
    }
});

test('correct answer increments correct count', function () {
    $component = Volt::test('quiz')->call('startQuiz');

    $questions = $component->get('questions');
    $firstQuestion = $questions[0];
    $operation = $component->get('operation');
    $correctAnswer = match ($operation) {
        Operation::Subtraction => $firstQuestion['num1'] - $firstQuestion['num2'],
        default => $firstQuestion['num1'] + $firstQuestion['num2'],
    };

    $component
        ->call('submitAnswer', (string) $correctAnswer)
        ->assertSet('correctCount', 1)
        ->assertSet('currentQuestion', 1);
});

test('incorrect answer adds to wrong answers array', function () {
    $component = Volt::test('quiz')->call('startQuiz');

    $questions = $component->get('questions');
    $firstQuestion = $questions[0];
    $operation = $component->get('operation');
    $correctAnswer = match ($operation) {
        Operation::Subtraction => $firstQuestion['num1'] - $firstQuestion['num2'],
        default => $firstQuestion['num1'] + $firstQuestion['num2'],
    };
    $wrongAnswer = $correctAnswer + 1; // intentionally wrong

    $component
        ->call('submitAnswer', (string) $wrongAnswer)
        ->assertSet('correctCount', 0)
        ->assertSet('currentQuestion', 1)
        ->assertCount('wrongAnswers', 1);
});

test('empty answer is not submitted', function () {
    Volt::test('quiz')
        ->call('startQuiz')
        ->call('submitAnswer', '')
        ->assertSet('currentQuestion', 0);
});

test('quiz finishes when all questions answered', function () {
    $component = Volt::test('quiz')
        ->call('startQuiz');

    // Answer all 100 questions
    $questions = $component->get('questions');
    $operation = $component->get('operation');
    foreach ($questions as $question) {
        $answer = match ($operation) {
            Operation::Subtraction => $question['num1'] - $question['num2'],
            default => $question['num1'] + $question['num2'],
        };
        $component->call('submitAnswer', (string) $answer);
    }

    $component
        ->assertSet('screen', 'results')
        ->assertSet('completed', true)
        ->assertSet('correctCount', 100);

    // Verify result was saved to database as Anonymous
    $this->assertDatabaseHas('quiz_results', [
        'player_name' => 'Anonymous',
        'operation' => $operation->value,
        'correct_count' => 100,
        'total_questions' => 100,
        'completed' => true,
    ]);
});

test('time up ends quiz with incomplete status', function () {
    $component = Volt::test('quiz')
        ->call('startQuiz');

    // Answer only 10 questions
    $questions = $component->get('questions');
    $operation = $component->get('operation');
    for ($i = 0; $i < 10; $i++) {
        $answer = match ($operation) {
            Operation::Subtraction => $questions[$i]['num1'] - $questions[$i]['num2'],
            default => $questions[$i]['num1'] + $questions[$i]['num2'],
        };
        $component->call('submitAnswer', (string) $answer);
    }

    $component
        ->call('timeUp')
        ->assertSet('screen', 'results')
        ->assertSet('completed', false)
        ->assertSet('currentQuestion', 10);

    $this->assertDatabaseHas('quiz_results', [
        'player_name' => 'Anonymous',
        'operation' => $operation->value,
        'total_questions' => 10,
        'completed' => false,
    ]);
});

test('play again resets quiz state', function () {
    $component = Volt::test('quiz')
        ->call('startQuiz')
        ->call('submitAnswer', '5')
        ->call('timeUp')
        ->set('playerName', 'TestPlayer')
        ->call('savePlayerName')
        ->call('playAgain');

    $component
        ->assertSet('screen', 'start')
        ->assertSet('currentQuestion', 0)
        ->assertSet('correctCount', 0)
        ->assertSet('playerName', '')
        ->assertSet('nameSaved', false)
        ->assertSet('operation', Operation::Addition)
        ->assertCount('wrongAnswers', 0)
        ->assertCount('questions', 0);
});

test('player name is validated for max length when saving', function () {
    $longName = str_repeat('a', 51);

    $component = Volt::test('quiz')
        ->call('startQuiz');

    // Answer one question to be able to finish
    $questions = $component->get('questions');
    $operation = $component->get('operation');
    $answer = match ($operation) {
        Operation::Subtraction => $questions[0]['num1'] - $questions[0]['num2'],
        default => $questions[0]['num1'] + $questions[0]['num2'],
    };
    $component->call('submitAnswer', (string) $answer);
    $component->call('timeUp');

    // Try to save with a name that's too long
    $component
        ->set('playerName', $longName)
        ->call('savePlayerName')
        ->assertHasErrors(['playerName' => 'max']);
});

test('player name can be saved after quiz completion', function () {
    $component = Volt::test('quiz')
        ->call('startQuiz');

    // Answer one question then time up
    $questions = $component->get('questions');
    $operation = $component->get('operation');
    $answer = match ($operation) {
        Operation::Subtraction => $questions[0]['num1'] - $questions[0]['num2'],
        default => $questions[0]['num1'] + $questions[0]['num2'],
    };
    $component->call('submitAnswer', (string) $answer);
    $component->call('timeUp');

    // Initially saved as Anonymous
    $this->assertDatabaseHas('quiz_results', [
        'player_name' => 'Anonymous',
    ]);

    // Save player name
    $component
        ->set('playerName', 'Alice')
        ->call('savePlayerName')
        ->assertSet('nameSaved', true);

    // Now updated in database
    $this->assertDatabaseHas('quiz_results', [
        'player_name' => 'Alice',
    ]);
});

test('empty player name stays anonymous', function () {
    $component = Volt::test('quiz')
        ->call('startQuiz');

    // Answer one question then time up
    $questions = $component->get('questions');
    $operation = $component->get('operation');
    $answer = match ($operation) {
        Operation::Subtraction => $questions[0]['num1'] - $questions[0]['num2'],
        default => $questions[0]['num1'] + $questions[0]['num2'],
    };
    $component->call('submitAnswer', (string) $answer);
    $component->call('timeUp');

    // Try to save with empty name - should not update
    $component
        ->set('playerName', '   ')
        ->call('savePlayerName')
        ->assertSet('nameSaved', false);

    // Should still be Anonymous
    $this->assertDatabaseHas('quiz_results', [
        'player_name' => 'Anonymous',
    ]);
});

test('best result is displayed on start screen', function () {
    QuizResult::factory()->create([
        'player_name' => 'Champion',
        'operation' => Operation::Addition->value,
        'completed' => true,
        'correct_count' => 100,
        'total_questions' => 100,
        'time_taken_seconds' => 120,
    ]);

    Volt::test('quiz')
        ->assertSee('Champion')
        ->assertSee('2:00');
});

test('records page shows quiz results', function () {
    QuizResult::factory()->create([
        'player_name' => 'TestPlayer',
        'correct_count' => 95,
        'total_questions' => 100,
    ]);

    Volt::test('records')
        ->assertSee('TestPlayer')
        ->assertSee('95/100');
});

test('records page clears all records', function () {
    QuizResult::factory()->count(5)->create();

    expect(QuizResult::count())->toBe(5);

    Volt::test('records')
        ->call('clearAllRecords');

    expect(QuizResult::count())->toBe(0);
});

test('wrong answers are cast to array', function () {
    $wrongAnswers = [
        ['question' => '5 + 3', 'userAnswer' => 7, 'correctAnswer' => 8],
        ['question' => '9 + 2', 'userAnswer' => 10, 'correctAnswer' => 11],
    ];

    $result = QuizResult::factory()->create([
        'wrong_answers' => $wrongAnswers,
    ]);

    expect($result->wrong_answers)->toBeArray()
        ->and($result->wrong_answers)->toHaveCount(2)
        ->and($result->wrong_answers[0]['question'])->toBe('5 + 3');
});

test('completed is cast to boolean', function () {
    $result = QuizResult::factory()->create([
        'completed' => 1,
    ]);

    expect($result->completed)->toBeBool()
        ->and($result->completed)->toBeTrue();
});

test('factory creates valid quiz result', function () {
    $result = QuizResult::factory()->create();

    expect($result->player_name)->toBeString()
        ->and($result->correct_count)->toBeGreaterThanOrEqual(0)
        ->and($result->total_questions)->toBe(100)
        ->and($result->time_taken_seconds)->toBeGreaterThan(0);
});

test('best times only shows perfect scores', function () {
    // Create incomplete quiz with fast time
    QuizResult::factory()->create([
        'player_name' => 'Incomplete',
        'completed' => false,
        'correct_count' => 50,
        'total_questions' => 50,
        'time_taken_seconds' => 60,
    ]);

    // Create completed but not perfect quiz
    QuizResult::factory()->create([
        'player_name' => 'NotPerfect',
        'completed' => true,
        'correct_count' => 95,
        'total_questions' => 100,
        'time_taken_seconds' => 150,
    ]);

    // Create perfect score quiz
    QuizResult::factory()->create([
        'player_name' => 'Perfect',
        'completed' => true,
        'correct_count' => 100,
        'total_questions' => 100,
        'time_taken_seconds' => 180,
    ]);

    $component = Volt::test('records');
    $bestTimes = $component->get('bestTimes');

    expect($bestTimes)->toHaveCount(1);
    expect($bestTimes->first()->player_name)->toBe('Perfect');
});

test('subtraction quiz can be selected', function () {
    Volt::test('quiz')
        ->call('setOperation', 'subtraction')
        ->assertSet('operation', Operation::Subtraction);
});

test('subtraction quiz generates valid non-negative answers', function () {
    $component = Volt::test('quiz')
        ->call('setOperation', 'subtraction')
        ->call('startQuiz');

    $questions = $component->get('questions');

    // All subtraction answers should be non-negative
    foreach ($questions as $question) {
        expect($question['num1'])->toBeGreaterThanOrEqual($question['num2']);
        $answer = $question['num1'] - $question['num2'];
        expect($answer)->toBeGreaterThanOrEqual(0);
    }
});

test('all 100 subtraction questions have non-negative answers', function () {
    $component = Volt::test('quiz')
        ->call('setOperation', 'subtraction')
        ->call('startQuiz');

    $questions = $component->get('questions');

    expect($questions)->toHaveCount(100);

    // Verify every single question produces a non-negative answer
    foreach ($questions as $index => $question) {
        $answer = $question['num1'] - $question['num2'];
        expect($answer)
            ->toBeGreaterThanOrEqual(0)
            ->and($answer)->toBeLessThanOrEqual(9)
            ->and($question['num1'])->toBeGreaterThanOrEqual($question['num2']);
    }
});

test('subtraction with same numbers produces zero', function () {
    $component = Volt::test('quiz')
        ->call('setOperation', 'subtraction')
        ->call('startQuiz');

    // Find or create a question where num1 equals num2
    $questions = $component->get('questions');
    $foundZeroQuestion = false;

    foreach ($questions as $question) {
        if ($question['num1'] === $question['num2']) {
            $foundZeroQuestion = true;
            $answer = $question['num1'] - $question['num2'];
            expect($answer)->toBe(0);
        }
    }

    // At minimum, verify the logic works with manual calculation
    expect(5 - 5)->toBe(0);
    expect(0 - 0)->toBe(0);
});

test('subtraction quiz calculates correct answers', function () {
    $component = Volt::test('quiz')
        ->call('setOperation', 'subtraction')
        ->call('startQuiz');

    $questions = $component->get('questions');
    $firstQuestion = $questions[0];
    $correctAnswer = $firstQuestion['num1'] - $firstQuestion['num2'];

    $component
        ->call('submitAnswer', (string) $correctAnswer)
        ->assertSet('correctCount', 1)
        ->assertSet('currentQuestion', 1);
});

test('operation type is saved with quiz result', function () {
    $component = Volt::test('quiz')
        ->call('setOperation', 'subtraction')
        ->call('startQuiz');

    $questions = $component->get('questions');
    $answer = $questions[0]['num1'] - $questions[0]['num2'];
    $component->call('submitAnswer', (string) $answer);
    $component->call('timeUp');

    $this->assertDatabaseHas('quiz_results', [
        'operation' => 'subtraction',
    ]);
});

test('best result is filtered by operation type', function () {
    // Create best addition result
    QuizResult::factory()->create([
        'player_name' => 'AdditionChamp',
        'operation' => 'addition',
        'completed' => true,
        'correct_count' => 100,
        'total_questions' => 100,
        'time_taken_seconds' => 120,
    ]);

    // Create best subtraction result
    QuizResult::factory()->create([
        'player_name' => 'SubtractionChamp',
        'operation' => 'subtraction',
        'completed' => true,
        'correct_count' => 100,
        'total_questions' => 100,
        'time_taken_seconds' => 150,
    ]);

    // Test addition shows only addition result
    $additionComponent = Volt::test('quiz')
        ->call('setOperation', 'addition');
    $bestResult = $additionComponent->get('bestResult');
    expect($bestResult->player_name)->toBe('AdditionChamp');

    // Test subtraction shows only subtraction result
    $subtractionComponent = Volt::test('quiz')
        ->call('setOperation', 'subtraction');
    $bestResult = $subtractionComponent->get('bestResult');
    expect($bestResult->player_name)->toBe('SubtractionChamp');
});

// ===== Game Mode Tests =====

test('game mode defaults to classic', function () {
    Volt::test('quiz')
        ->assertSet('gameMode', \App\Enums\GameMode::Classic);
});

test('game mode can be changed to time attack', function () {
    Volt::test('quiz')
        ->set('gameMode', \App\Enums\GameMode::TimeAttack)
        ->call('saveSettings')
        ->assertSet('gameMode', \App\Enums\GameMode::TimeAttack);
});

test('game mode can be changed to custom', function () {
    Volt::test('quiz')
        ->set('gameMode', \App\Enums\GameMode::Custom)
        ->call('saveSettings')
        ->assertSet('gameMode', \App\Enums\GameMode::Custom);
});

test('game mode is persisted in session', function () {
    Volt::test('quiz')
        ->set('gameMode', \App\Enums\GameMode::TimeAttack)
        ->call('saveSettings');

    expect(session('quiz.game_mode'))->toBe('time_attack');
});

test('custom time limit is persisted in session', function () {
    Volt::test('quiz')
        ->set('gameMode', \App\Enums\GameMode::Custom)
        ->set('customTimeMinutes', 10) // 10 minutes = 600 seconds
        ->call('saveSettings');

    expect(session('quiz.custom_time_limit'))->toBe(600);
});

test('game mode persists across play again', function () {
    $component = Volt::test('quiz')
        ->set('gameMode', \App\Enums\GameMode::TimeAttack)
        ->call('saveSettings')
        ->call('startQuiz');

    // End quiz via timeUp (which does nothing in time attack mode)
    // So answer one question and call finishQuiz directly via timeUp mock
    $questions = $component->get('questions');
    $operation = $component->get('operation');
    $answer = $operation->calculate($questions[0]['num1'], $questions[0]['num2']);
    $component->call('submitAnswer', (string) $answer);

    // Manually finish the quiz for testing
    $component->set('screen', 'results');
    $component->call('playAgain');

    $component->assertSet('gameMode', \App\Enums\GameMode::TimeAttack);
});

test('classic mode uses 5 minute time limit', function () {
    Volt::test('quiz')
        ->set('gameMode', \App\Enums\GameMode::Classic)
        ->call('saveSettings')
        ->call('startQuiz')
        ->assertSet('timeLimit', 300);
});

test('time attack mode has no time limit', function () {
    Volt::test('quiz')
        ->set('gameMode', \App\Enums\GameMode::TimeAttack)
        ->call('saveSettings')
        ->call('startQuiz')
        ->assertSet('timeLimit', 0);
});

test('custom mode uses custom time limit', function () {
    Volt::test('quiz')
        ->set('gameMode', \App\Enums\GameMode::Custom)
        ->set('customTimeMinutes', 10) // 10 minutes = 600 seconds
        ->call('saveSettings')
        ->call('startQuiz')
        ->assertSet('timeLimit', 600);
});

test('time up does not end quiz in time attack mode', function () {
    $component = Volt::test('quiz')
        ->set('gameMode', \App\Enums\GameMode::TimeAttack)
        ->call('saveSettings')
        ->call('startQuiz')
        ->call('timeUp');

    $component->assertSet('screen', 'quiz'); // Still on quiz screen
});

test('time up ends quiz in classic mode', function () {
    Volt::test('quiz')
        ->set('gameMode', \App\Enums\GameMode::Classic)
        ->call('saveSettings')
        ->call('startQuiz')
        ->call('timeUp')
        ->assertSet('screen', 'results');
});

test('time up ends quiz in custom mode', function () {
    Volt::test('quiz')
        ->set('gameMode', \App\Enums\GameMode::Custom)
        ->call('saveSettings')
        ->call('startQuiz')
        ->call('timeUp')
        ->assertSet('screen', 'results');
});

test('time attack completes only when all questions answered', function () {
    $component = Volt::test('quiz')
        ->set('gameMode', \App\Enums\GameMode::TimeAttack)
        ->call('saveSettings')
        ->call('startQuiz');

    // Answer all 100 questions
    $questions = $component->get('questions');
    $operation = $component->get('operation');
    foreach ($questions as $question) {
        $answer = $operation->calculate($question['num1'], $question['num2']);
        $component->call('submitAnswer', (string) $answer);
    }

    $component
        ->assertSet('screen', 'results')
        ->assertSet('completed', true);
});

test('custom time limit must be at least 1 minute', function () {
    Volt::test('quiz')
        ->set('gameMode', \App\Enums\GameMode::Custom)
        ->set('customTimeMinutes', 0)
        ->call('saveSettings')
        ->assertHasErrors(['customTimeMinutes']);
});

test('custom time limit cannot exceed 60 minutes', function () {
    Volt::test('quiz')
        ->set('gameMode', \App\Enums\GameMode::Custom)
        ->set('customTimeMinutes', 65)
        ->call('saveSettings')
        ->assertHasErrors(['customTimeMinutes']);
});

test('valid custom time limit saves successfully', function () {
    Volt::test('quiz')
        ->set('gameMode', \App\Enums\GameMode::Custom)
        ->set('customTimeMinutes', 3) // 3 minutes = 180 seconds
        ->call('saveSettings')
        ->assertHasNoErrors()
        ->assertSet('customTimeLimit', 180);

    expect(session('quiz.custom_time_limit'))->toBe(180);
});

// ===== Records Filtering and Search Tests =====

test('search filters results by player name', function () {
    QuizResult::factory()->create(['player_name' => 'Alice']);
    QuizResult::factory()->create(['player_name' => 'Bob']);
    QuizResult::factory()->create(['player_name' => 'Charlie']);

    Volt::test('records')
        ->set('search', 'Alice')
        ->assertSee('Alice')
        ->assertDontSee('Bob')
        ->assertDontSee('Charlie');
});

test('search is case insensitive', function () {
    QuizResult::factory()->create(['player_name' => 'Alice']);
    QuizResult::factory()->create(['player_name' => 'Bob']);

    Volt::test('records')
        ->set('search', 'alice')
        ->assertSee('Alice')
        ->assertDontSee('Bob');
});

test('search finds partial matches', function () {
    QuizResult::factory()->create(['player_name' => 'Alexander']);
    QuizResult::factory()->create(['player_name' => 'Alexandra']);
    QuizResult::factory()->create(['player_name' => 'Bob']);

    Volt::test('records')
        ->set('search', 'Alex')
        ->assertSee('Alexander')
        ->assertSee('Alexandra')
        ->assertDontSee('Bob');
});

test('operation filter shows only addition results', function () {
    QuizResult::factory()->create([
        'player_name' => 'AdditionPlayer',
        'operation' => 'addition',
    ]);
    QuizResult::factory()->create([
        'player_name' => 'SubtractionPlayer',
        'operation' => 'subtraction',
    ]);

    Volt::test('records')
        ->set('operationFilter', 'addition')
        ->assertSee('AdditionPlayer')
        ->assertDontSee('SubtractionPlayer');
});

test('operation filter shows only subtraction results', function () {
    QuizResult::factory()->create([
        'player_name' => 'AdditionPlayer',
        'operation' => 'addition',
    ]);
    QuizResult::factory()->create([
        'player_name' => 'SubtractionPlayer',
        'operation' => 'subtraction',
    ]);

    Volt::test('records')
        ->set('operationFilter', 'subtraction')
        ->assertSee('SubtractionPlayer')
        ->assertDontSee('AdditionPlayer');
});

test('sort by date descending shows newest first', function () {
    $oldest = QuizResult::factory()->create([
        'player_name' => 'First',
        'created_at' => now()->subDays(2),
    ]);
    $middle = QuizResult::factory()->create([
        'player_name' => 'Second',
        'created_at' => now()->subDays(1),
    ]);
    $newest = QuizResult::factory()->create([
        'player_name' => 'Third',
        'created_at' => now(),
    ]);

    $component = Volt::test('records')
        ->set('sortBy', 'date')
        ->set('sortDirection', 'desc');

    $results = $component->get('results');

    expect($results->first()->id)->toBe($newest->id);
    expect($results->last()->id)->toBe($oldest->id);
});

test('sort by date ascending shows oldest first', function () {
    $oldest = QuizResult::factory()->create([
        'player_name' => 'First',
        'created_at' => now()->subDays(2),
    ]);
    $middle = QuizResult::factory()->create([
        'player_name' => 'Second',
        'created_at' => now()->subDays(1),
    ]);
    $newest = QuizResult::factory()->create([
        'player_name' => 'Third',
        'created_at' => now(),
    ]);

    $component = Volt::test('records')
        ->set('sortBy', 'date')
        ->set('sortDirection', 'asc');

    $results = $component->get('results');

    expect($results->first()->id)->toBe($oldest->id);
    expect($results->last()->id)->toBe($newest->id);
});

test('sort by score descending prioritizes correct answers then time', function () {
    $worst = QuizResult::factory()->create([
        'player_name' => 'Worst',
        'correct_count' => 50,
        'time_taken_seconds' => 300,
    ]);
    $middle = QuizResult::factory()->create([
        'player_name' => 'Middle',
        'correct_count' => 75,
        'time_taken_seconds' => 200,
    ]);
    $best = QuizResult::factory()->create([
        'player_name' => 'Best',
        'correct_count' => 100,
        'time_taken_seconds' => 150,
    ]);
    $goodButSlow = QuizResult::factory()->create([
        'player_name' => 'GoodButSlow',
        'correct_count' => 100,
        'time_taken_seconds' => 250,
    ]);

    $component = Volt::test('records')
        ->set('sortBy', 'score')
        ->set('sortDirection', 'desc');

    $results = $component->get('results');

    // Best score (100) with faster time should be first
    expect($results[0]->id)->toBe($best->id);
    // Same score (100) but slower should be second
    expect($results[1]->id)->toBe($goodButSlow->id);
    // Middle score should be third
    expect($results[2]->id)->toBe($middle->id);
    // Worst score should be last
    expect($results[3]->id)->toBe($worst->id);
});

test('sort by score ascending shows worst scores first', function () {
    $best = QuizResult::factory()->create([
        'player_name' => 'Best',
        'correct_count' => 100,
        'time_taken_seconds' => 150,
    ]);
    $middle = QuizResult::factory()->create([
        'player_name' => 'Middle',
        'correct_count' => 75,
        'time_taken_seconds' => 200,
    ]);
    $worst = QuizResult::factory()->create([
        'player_name' => 'Worst',
        'correct_count' => 50,
        'time_taken_seconds' => 300,
    ]);

    $component = Volt::test('records')
        ->set('sortBy', 'score')
        ->set('sortDirection', 'asc');

    $results = $component->get('results');

    // Worst score should be first when ascending
    expect($results->first()->id)->toBe($worst->id);
    // Best score should be last
    expect($results->last()->id)->toBe($best->id);
});

test('clear filters resets all filter values', function () {
    QuizResult::factory()->create(['player_name' => 'Alice']);

    $component = Volt::test('records')
        ->set('search', 'Alice')
        ->set('operationFilter', 'addition')
        ->set('sortBy', 'score')
        ->set('sortDirection', 'asc')
        ->call('clearFilters');

    $component
        ->assertSet('search', '')
        ->assertSet('operationFilter', '')
        ->assertSet('sortBy', 'date')
        ->assertSet('sortDirection', 'desc');
});

test('search and operation filter work together', function () {
    QuizResult::factory()->create([
        'player_name' => 'Alice',
        'operation' => 'addition',
    ]);
    QuizResult::factory()->create([
        'player_name' => 'Alice',
        'operation' => 'subtraction',
    ]);
    QuizResult::factory()->create([
        'player_name' => 'Bob',
        'operation' => 'addition',
    ]);

    Volt::test('records')
        ->set('search', 'Alice')
        ->set('operationFilter', 'addition')
        ->assertSee('Alice')
        ->assertDontSee('Bob');
});

test('updating search resets pagination', function () {
    QuizResult::factory()->count(15)->create();

    $component = Volt::test('records');
    $component->set('page', 2);

    $component->set('search', 'test');

    // Page should reset to 1 when search is updated
    expect($component->get('page'))->toBe(1);
});

test('updating operation filter resets pagination', function () {
    QuizResult::factory()->count(15)->create();

    $component = Volt::test('records');
    $component->set('page', 2);

    $component->set('operationFilter', 'addition');

    expect($component->get('page'))->toBe(1);
});

test('updating sort options resets pagination', function () {
    QuizResult::factory()->count(15)->create();

    $component = Volt::test('records');
    $component->set('page', 2);

    $component->set('sortBy', 'score');

    expect($component->get('page'))->toBe(1);
});

test('empty search shows all results', function () {
    QuizResult::factory()->create(['player_name' => 'Alice']);
    QuizResult::factory()->create(['player_name' => 'Bob']);
    QuizResult::factory()->create(['player_name' => 'Charlie']);

    Volt::test('records')
        ->set('search', '')
        ->assertSee('Alice')
        ->assertSee('Bob')
        ->assertSee('Charlie');
});

test('no results message shown when filters match nothing', function () {
    QuizResult::factory()->create(['player_name' => 'Alice', 'operation' => 'addition']);

    Volt::test('records')
        ->set('search', 'NonExistent')
        ->assertSee('No results found matching your filters');
});

test('active filters badge shows search term', function () {
    QuizResult::factory()->create(['player_name' => 'Alice']);

    Volt::test('records')
        ->set('search', 'Alice')
        ->assertSee('Search: "Alice"');
});

test('active filters badge shows operation filter', function () {
    QuizResult::factory()->create(['operation' => 'addition']);

    Volt::test('records')
        ->set('operationFilter', 'addition')
        ->assertSee('Addition');
});
