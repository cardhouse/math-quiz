<?php

use App\Enums\GameMode;
use App\Enums\Operation;
use App\Models\QuizResult;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;

new class extends Component {
    #[Validate('nullable|string|max:50')]
    public string $playerName = '';

    public string $screen = 'start'; // start, quiz, results
    public Operation $operation = Operation::Addition;
    public int $currentQuestion = 0;
    public int $totalQuestions = 100;
    public int $timeLimit = 300; // 5 minutes in seconds
    public int $startTime = 0;

    /** @var array<int, array{num1: int, num2: int, userAnswer: int|null, correct: bool|null}> */
    public array $questions = [];

    public int $correctCount = 0;

    /** @var array<int, array{question: string, userAnswer: int, correctAnswer: int}> */
    public array $wrongAnswers = [];

    public bool $completed = false;
    public int $timeTaken = 0;
    public ?QuizResult $savedResult = null;
    public bool $nameSaved = false;

    // Game mode settings
    public GameMode $gameMode = GameMode::Classic;

    #[Validate('required|integer|min:30|max:3600')]
    public int $customTimeLimit = 300;

    #[Validate('required|integer|min:1|max:60')]
    public int $customTimeMinutes = 5;

    public bool $showSettingsModal = false;

    public function mount(): void
    {
        // Load settings from session
        $this->gameMode = GameMode::tryFrom(session('quiz.game_mode', 'classic')) ?? GameMode::Classic;
        $this->customTimeLimit = session('quiz.custom_time_limit', 300);
        $this->customTimeMinutes = (int) ceil($this->customTimeLimit / 60);
    }

    public function saveSettings(): void
    {
        if ($this->gameMode === GameMode::Custom) {
            $this->validate(['customTimeMinutes' => 'required|integer|min:1|max:60']);
            // Convert minutes to seconds
            $this->customTimeLimit = $this->customTimeMinutes * 60;
        }

        session([
            'quiz.game_mode' => $this->gameMode->value,
            'quiz.custom_time_limit' => $this->customTimeLimit,
        ]);

        $this->modal('settings')->close();
    }

    /**
     * Get the time limit in minutes for display
     */
    public function getTimeLimitMinutesProperty(): int
    {
        return match ($this->gameMode) {
            GameMode::Classic => 5,
            GameMode::TimeAttack => 0,
            GameMode::Custom => $this->customTimeMinutes,
        };
    }

    /**
     * Get all available operations
     *
     * @return array<Operation>
     */
    public function getAvailableOperations(): array
    {
        return Operation::cases();
    }

    public function setOperation(string $operationValue): void
    {
        $this->operation = Operation::from($operationValue);
    }

    public function startQuiz(): void
    {
        // Set time limit based on game mode
        $this->timeLimit = $this->gameMode->getTimeLimit($this->customTimeLimit);

        $this->generateQuestions();
        $this->startTime = time();
        $this->screen = 'quiz';

        $this->dispatch('start-timer');
    }

    public function generateQuestions(): void
    {
        $this->questions = [];
        for ($i = 0; $i < $this->totalQuestions; $i++) {
            $num1 = random_int(0, 9);
            $num2 = random_int(0, 9);

            // Adjust numbers based on operation requirements
            [$num1, $num2] = $this->operation->adjustNumbers($num1, $num2);

            $this->questions[] = [
                'num1' => $num1,
                'num2' => $num2,
                'userAnswer' => null,
                'correct' => null,
            ];
        }
    }

    public function submitAnswer(string $answer): void
    {
        if ($answer === '' || $this->screen !== 'quiz') {
            return;
        }

        $question = $this->questions[$this->currentQuestion];
        $correctAnswer = $this->operation->calculate($question['num1'], $question['num2']);
        $userAnswer = (int) $answer;

        $this->questions[$this->currentQuestion]['userAnswer'] = $userAnswer;
        $this->questions[$this->currentQuestion]['correct'] = $userAnswer === $correctAnswer;

        if ($userAnswer === $correctAnswer) {
            $this->correctCount++;
        } else {
            $this->wrongAnswers[] = [
                'question' => "{$question['num1']} {$this->operation->symbol()} {$question['num2']}",
                'userAnswer' => $userAnswer,
                'correctAnswer' => $correctAnswer,
            ];
        }

        $this->currentQuestion++;

        if ($this->currentQuestion >= $this->totalQuestions) {
            $this->finishQuiz(true);
        }
    }

    public function timeUp(): void
    {
        // Time Attack mode has no time limit, so ignore timeUp
        if ($this->gameMode === GameMode::TimeAttack) {
            return;
        }

        if ($this->screen === 'quiz') {
            $this->finishQuiz(false);
        }
    }

    public function finishQuiz(bool $completed): void
    {
        $this->completed = $completed;
        $this->timeTaken = time() - $this->startTime;
        $this->screen = 'results';

        $this->savedResult = QuizResult::create([
            'player_name' => 'Anonymous',
            'operation' => $this->operation->value,
            'correct_count' => $this->correctCount,
            'total_questions' => $this->currentQuestion,
            'time_taken_seconds' => $this->timeTaken,
            'completed' => $completed,
            'wrong_answers' => $this->wrongAnswers,
        ]);
    }

    public function savePlayerName(): void
    {
        $this->validate();

        if ($this->savedResult && ! empty(trim($this->playerName))) {
            $this->savedResult->update([
                'player_name' => trim($this->playerName),
            ]);
            $this->nameSaved = true;
        }
    }

    public function playAgain(): void
    {
        $this->reset([
            'currentQuestion',
            'questions',
            'correctCount',
            'wrongAnswers',
            'completed',
            'timeTaken',
            'savedResult',
            'playerName',
            'nameSaved',
        ]);
        $this->operation = Operation::Addition;
        $this->screen = 'start';
        // Game mode settings persist from session - reload them
        $this->gameMode = GameMode::tryFrom(session('quiz.game_mode', 'classic')) ?? GameMode::Classic;
        $this->customTimeLimit = session('quiz.custom_time_limit', 300);
        $this->customTimeMinutes = (int) ceil($this->customTimeLimit / 60);
    }

    public function getFormattedTimeTakenProperty(): string
    {
        $minutes = floor($this->timeTaken / 60);
        $seconds = $this->timeTaken % 60;

        return sprintf('%d:%02d', $minutes, $seconds);
    }

    public function getProgressPercentageProperty(): float
    {
        return ($this->currentQuestion / $this->totalQuestions) * 100;
    }

    public function getBestResultProperty(): ?QuizResult
    {
        return QuizResult::where('completed', true)
            ->where('operation', $this->operation->value)
            ->orderBy('time_taken_seconds', 'asc')
            ->first();
    }
}; ?>

<div
    x-data="{
        answer: '',
        timeRemaining: {{ $timeLimit }},
        elapsedTime: 0,
        isTimeAttack: {{ $gameMode === App\Enums\GameMode::TimeAttack ? 'true' : 'false' }},
        timerInterval: null,
        formatTime(seconds) {
            const mins = Math.floor(seconds / 60);
            const secs = seconds % 60;
            return mins + ':' + secs.toString().padStart(2, '0');
        },
        getDisplayTime() {
            return this.isTimeAttack ? this.elapsedTime : this.timeRemaining;
        },
        appendNumber(num) {
            if (this.answer.length < 2) {
                this.answer += num.toString();
            }
        },
        backspace() {
            this.answer = this.answer.slice(0, -1);
        },
        submit() {
            if (this.answer === '') return;
            $wire.submitAnswer(this.answer);
            this.answer = '';
        },
        handleKeydown(e) {
            if ($wire.screen !== 'quiz') return;
            if (e.key >= '0' && e.key <= '9') {
                e.preventDefault();
                this.appendNumber(parseInt(e.key));
            } else if (e.key === 'Backspace') {
                e.preventDefault();
                this.backspace();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                this.submit();
            }
        },
        startTimer() {
            this.timeRemaining = {{ $timeLimit }};
            this.elapsedTime = 0;
            this.isTimeAttack = {{ $gameMode === App\Enums\GameMode::TimeAttack ? 'true' : 'false' }};
            this.answer = '';

            if (this.isTimeAttack) {
                // Time Attack: count UP from 0
                this.timerInterval = setInterval(() => {
                    this.elapsedTime++;
                }, 1000);
            } else {
                // Classic/Custom: count DOWN from timeLimit
                this.timerInterval = setInterval(() => {
                    if (this.timeRemaining > 0) {
                        this.timeRemaining--;
                    } else {
                        clearInterval(this.timerInterval);
                        $wire.timeUp();
                    }
                }, 1000);
            }
        },
        stopTimer() {
            if (this.timerInterval) {
                clearInterval(this.timerInterval);
                this.timerInterval = null;
            }
        }
    }"
    x-on:start-timer.window="startTimer()"
    x-on:keydown.window="handleKeydown($event)"
    x-init="$watch('$wire.screen', (value) => { if (value !== 'quiz') stopTimer(); })"
    class="flex-1 flex flex-col relative"
>
    {{-- Settings Button (visible on start screen) --}}
    @if ($screen === 'start')
        <div class="absolute top-4 right-4">
            <flux:modal.trigger name="settings">
                <flux:button variant="ghost" size="sm" icon="cog-6-tooth" />
            </flux:modal.trigger>
        </div>
    @endif

    {{-- Start Screen --}}
    @if ($screen === 'start')
        <div class="flex-1 flex items-center justify-center p-4">
            <div class="w-full max-w-md">
                <flux:card class="text-center">
                    <div class="mb-6">
                        <flux:heading size="xl" class="mb-4">Math Quiz</flux:heading>
                        <flux:modal.trigger name="settings">
                            <flux:badge size="sm" class="mb-4 cursor-pointer hover:opacity-80 transition-opacity">
                                {{ $gameMode->label() }}
                            </flux:badge>
                        </flux:modal.trigger>

                        {{-- Operation Type Selector --}}
                        <div class="flex justify-center gap-3 mb-4">
                            @foreach ($this->getAvailableOperations() as $op)
                                <flux:button
                                    wire:click="setOperation('{{ $op->value }}')"
                                    variant="{{ $operation === $op ? 'primary' : 'outline' }}"
                                    class="flex flex-col items-center justify-center w-24 h-24 {{ $operation === $op ? 'scale-105' : '' }}"
                                >
                                    <span class="text-4xl mb-1">{{ $op->symbol() }}</span>
                                </flux:button>
                            @endforeach
                        </div>

                        <flux:text class="mt-2">
                            @if ($gameMode === App\Enums\GameMode::TimeAttack)
                                100 {{ strtolower($operation->label()) }} problems, race to finish!
                            @else
                                100 {{ strtolower($operation->label()) }} problems in {{ $this->timeLimitMinutes }} {{ Str::plural('minute', $this->timeLimitMinutes) }}.
                            @endif
                        </flux:text>
                    </div>

                    <div class="space-y-4">
                        <flux:button
                            wire:click="startQuiz"
                            variant="primary"
                            class="w-full text-lg py-3"
                        >
                            Start Quiz
                        </flux:button>

                        <flux:button
                            href="{{ route('records') }}"
                            variant="ghost"
                            class="w-full"
                        >
                            View Records
                        </flux:button>
                    </div>

                    @if ($this->bestResult)
                        <div class="mt-6 pt-4 border-t border-zinc-200 dark:border-zinc-700">
                            <flux:text size="sm" class="text-zinc-500">
                                Best Time: {{ $this->bestResult->formatted_time }} by {{ $this->bestResult->player_name }}
                            </flux:text>
                        </div>
                    @endif
                </flux:card>
            </div>
        </div>
    @endif

    {{-- Quiz Screen --}}
    @if ($screen === 'quiz')
        <div class="flex flex-col h-full">
            {{-- Timer and Progress --}}
            <div class="bg-white dark:bg-zinc-800 shadow-sm p-3">
                <div class="max-w-md mx-auto flex items-center justify-between">
                    <div
                        class="inline-flex items-center px-2.5 py-1 rounded-md text-sm font-medium transition-colors"
                        :class="{
                            'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400': isTimeAttack,
                            'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400': !isTimeAttack && timeRemaining <= 60,
                            'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400': !isTimeAttack && timeRemaining > 60 && timeRemaining <= 120,
                            'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400': !isTimeAttack && timeRemaining > 120
                        }"
                    >
                        <span x-text="formatTime(getDisplayTime())"></span>
                    </div>
                    <flux:text size="sm">
                        {{ $currentQuestion + 1 }} / {{ $totalQuestions }}
                    </flux:text>
                </div>
                <div class="max-w-md mx-auto mt-2">
                    <div class="h-2 bg-zinc-200 dark:bg-zinc-700 rounded-full overflow-hidden">
                        <div
                            class="h-full bg-blue-500 transition-all duration-300"
                            style="width: {{ $this->progressPercentage }}%"
                        ></div>
                    </div>
                </div>
            </div>

            {{-- Question Display --}}
            <div class="flex-1 flex items-center justify-center p-4">
                <div class="text-center">
                    @php
                        $q = $questions[$currentQuestion];
                    @endphp
                    <div class="text-7xl sm:text-8xl font-bold mb-8 tracking-wider">
                        <span>{{ $q['num1'] }}</span>
                        <span class="text-blue-500 mx-2">{{ $operation->symbol() }}</span>
                        <span>{{ $q['num2'] }}</span>
                    </div>
                    <div class="text-5xl sm:text-6xl font-bold h-20 flex items-center justify-center bg-white dark:bg-zinc-800 rounded-xl shadow-inner min-w-32 mx-auto px-8">
                        <span x-text="answer || '_'"></span>
                    </div>
                </div>
            </div>

            {{-- Number Pad --}}
            <div class="bg-white dark:bg-zinc-800 p-4 pb-8">
                <div class="max-w-xs mx-auto grid grid-cols-3 gap-3">
                    @foreach (range(1, 9) as $num)
                        <button
                            type="button"
                            @click="appendNumber({{ $num }})"
                            class="text-2xl py-6 font-bold rounded-lg bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-700 dark:hover:bg-zinc-600 transition-colors touch-manipulation"
                        >
                            {{ $num }}
                        </button>
                    @endforeach
                    <button
                        type="button"
                        @click="backspace()"
                        class="text-xl py-6 rounded-lg hover:bg-zinc-100 dark:hover:bg-zinc-700 transition-colors flex items-center justify-center touch-manipulation"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9.75 14.25 12m0 0 2.25 2.25M14.25 12l2.25-2.25M14.25 12 12 14.25m-2.58 4.92-6.374-6.375a1.125 1.125 0 0 1 0-1.59L9.42 4.83c.21-.211.497-.33.795-.33H19.5a2.25 2.25 0 0 1 2.25 2.25v10.5a2.25 2.25 0 0 1-2.25 2.25h-9.284c-.298 0-.585-.119-.795-.33Z" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        @click="appendNumber(0)"
                        class="text-2xl py-6 font-bold rounded-lg bg-zinc-100 hover:bg-zinc-200 dark:bg-zinc-700 dark:hover:bg-zinc-600 transition-colors touch-manipulation"
                    >
                        0
                    </button>
                    <button
                        type="button"
                        @click="submit()"
                        :disabled="answer === ''"
                        class="text-xl py-6 font-bold rounded-lg bg-blue-500 hover:bg-blue-600 text-white transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center touch-manipulation"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Results Screen --}}
    @if ($screen === 'results')
        <div class="flex-1 flex items-center justify-center p-4">
            <div class="w-full max-w-md">
                <flux:card>
                    <div class="text-center mb-6">
                        @if ($completed && count($wrongAnswers) === 0)
                            <div class="text-6xl mb-4">100%</div>
                            <flux:heading size="xl">Perfect Score!</flux:heading>
                        @elseif ($completed)
                            <div class="text-6xl mb-4">{{ round(($correctCount / $totalQuestions) * 100) }}%</div>
                            <flux:heading size="xl">All Done!</flux:heading>
                        @else
                            <div class="text-6xl mb-4">{{ $currentQuestion }}</div>
                            <flux:heading size="xl">Time's Up!</flux:heading>
                        @endif
                    </div>

                    <div class="space-y-4 mb-6">
                        <div class="flex justify-between items-center p-3 bg-zinc-50 dark:bg-zinc-800 rounded-lg">
                            <flux:text>Questions Answered</flux:text>
                            <flux:text class="font-bold">{{ $currentQuestion }} / {{ $totalQuestions }}</flux:text>
                        </div>

                        <div class="flex justify-between items-center p-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                            <flux:text class="text-green-700 dark:text-green-400">Correct</flux:text>
                            <flux:text class="font-bold text-green-700 dark:text-green-400">{{ $correctCount }}</flux:text>
                        </div>

                        @if (count($wrongAnswers) > 0)
                            <div class="flex justify-between items-center p-3 bg-red-50 dark:bg-red-900/20 rounded-lg">
                                <flux:text class="text-red-700 dark:text-red-400">Incorrect</flux:text>
                                <flux:text class="font-bold text-red-700 dark:text-red-400">{{ count($wrongAnswers) }}</flux:text>
                            </div>
                        @endif

                        <div class="flex justify-between items-center p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                            <flux:text class="text-blue-700 dark:text-blue-400">Time</flux:text>
                            <flux:text class="font-bold text-blue-700 dark:text-blue-400">{{ $this->formattedTimeTaken }}</flux:text>
                        </div>
                    </div>

                    @if (count($wrongAnswers) > 0)
                        <div class="mb-6">
                            <flux:heading size="sm" class="mb-3">Problems to Practice</flux:heading>
                            <div class="max-h-48 overflow-y-auto space-y-2">
                                @foreach ($wrongAnswers as $wrong)
                                    <div class="flex justify-between items-center p-2 bg-red-50 dark:bg-red-900/20 rounded text-sm">
                                        <span>{{ $wrong['question'] }} = <span class="line-through text-red-500">{{ $wrong['userAnswer'] }}</span></span>
                                        <span class="font-bold text-green-600">{{ $wrong['correctAnswer'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Add Name to Leaderboard --}}
                    <div class="mb-6 p-4 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                        @if ($nameSaved)
                            <div class="flex items-center justify-center gap-2 text-purple-700 dark:text-purple-400">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                                <flux:text class="font-medium">Saved as {{ $savedResult->player_name }}!</flux:text>
                            </div>
                        @else
                            <flux:heading size="sm" class="mb-3 text-center">Add your name to the leaderboard</flux:heading>
                            <div class="flex gap-2">
                                <flux:input
                                    wire:model="playerName"
                                    placeholder="Your name"
                                    wire:keydown.enter="savePlayerName"
                                    class="flex-1"
                                />
                                <flux:button
                                    wire:click="savePlayerName"
                                    variant="primary"
                                >
                                    Save
                                </flux:button>
                            </div>
                            <flux:text size="xs" class="mt-2 text-center text-zinc-500">
                                Leave blank to stay anonymous
                            </flux:text>
                        @endif
                    </div>

                    <div class="space-y-3">
                        <flux:button
                            wire:click="playAgain"
                            variant="primary"
                            class="w-full text-lg py-3"
                        >
                            Play Again
                        </flux:button>

                        <flux:button
                            href="{{ route('records') }}"
                            variant="ghost"
                            class="w-full"
                        >
                            View All Records
                        </flux:button>
                    </div>
                </flux:card>
            </div>
        </div>
    @endif

    {{-- Settings Modal --}}
    <flux:modal name="settings" class="md:w-96">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Quiz Settings</flux:heading>
                <flux:text class="mt-2">Choose your game mode and customize your experience.</flux:text>
            </div>

            <flux:radio.group wire:model.live="gameMode" label="Game Mode" variant="cards" class="flex-col sm:flex-row">
                <flux:radio value="classic" label="Classic (5 min)" description="Complete 100 problems in 5 minutes" />
                <flux:radio value="time_attack" label="Time Attack" description="Race to finish with no time limit" />
                <flux:radio value="custom" label="Custom Time" description="Set your own time limit" />
            </flux:radio.group>

            @if ($gameMode === App\Enums\GameMode::Custom)
                <flux:field>
                    <flux:label>Time Limit</flux:label>
                    <flux:input.group>
                        <flux:input
                            wire:model="customTimeMinutes"
                            type="number"
                            inputmode="numeric"
                            min="1"
                            max="60"
                            placeholder="5"
                            class="w-20"
                        />
                        <flux:input.group.suffix>minutes</flux:input.group.suffix>
                    </flux:input.group>
                    <flux:description>Choose between 1 and 60 minutes</flux:description>
                    <flux:error name="customTimeMinutes" />
                </flux:field>
            @endif

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Cancel</flux:button>
                </flux:modal.close>
                <flux:button wire:click="saveSettings" variant="primary">Save Settings</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
