<?php

use App\Models\QuizResult;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public function clearAllRecords(): void
    {
        QuizResult::truncate();
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<QuizResult>
     */
    public function getResultsProperty(): LengthAwarePaginator
    {
        return QuizResult::orderBy('created_at', 'desc')->paginate(10);
    }

    /**
     * @return Collection<int, QuizResult>
     */
    public function getBestTimesProperty(): Collection
    {
        return QuizResult::where('completed', true)
            ->where('correct_count', 100)
            ->orderBy('time_taken_seconds', 'asc')
            ->limit(5)
            ->get();
    }
}; ?>

<div class="min-h-screen">
    {{-- Header --}}
    <div class="bg-white dark:bg-zinc-800 shadow-sm">
        <div class="max-w-4xl mx-auto px-4 py-4 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <flux:button href="{{ route('home') }}" variant="ghost" size="sm">
                    <flux:icon.arrow-left class="size-4" />
                    Back
                </flux:button>
                <flux:heading size="lg">Quiz Records</flux:heading>
            </div>
            @if ($this->results->total() > 0)
                <flux:button
                    wire:click="clearAllRecords"
                    wire:confirm="Are you sure you want to clear all records? This cannot be undone."
                    variant="danger"
                    size="sm"
                >
                    Clear All
                </flux:button>
            @endif
        </div>
    </div>

    <div class="max-w-4xl mx-auto px-4 py-6 space-y-6">
        {{-- Best Times Leaderboard --}}
        @if ($this->bestTimes->count() > 0)
            <flux:card>
                <flux:heading size="lg" class="mb-4">Best Times (Perfect Scores)</flux:heading>
                <div class="space-y-3">
                    @foreach ($this->bestTimes as $index => $result)
                        <div class="flex items-center gap-4 p-3 rounded-lg {{ $index === 0 ? 'bg-yellow-50 dark:bg-yellow-900/20' : 'bg-zinc-50 dark:bg-zinc-800' }}">
                            <div class="text-2xl font-bold w-10 text-center">
                                @if ($index === 0)
                                    <span class="text-yellow-500">1st</span>
                                @elseif ($index === 1)
                                    <span class="text-zinc-400">2nd</span>
                                @elseif ($index === 2)
                                    <span class="text-amber-600">3rd</span>
                                @else
                                    <span class="text-zinc-400">{{ $index + 1 }}th</span>
                                @endif
                            </div>
                            <div class="flex-1">
                                <flux:text class="font-semibold">{{ $result->player_name }}</flux:text>
                                <flux:text size="sm" class="text-zinc-500">
                                    @php
                                        $opSymbol = match($result->operation ?? 'addition') {
                                            'subtraction' => '−',
                                            default => '+',
                                        };
                                        $opLabel = match($result->operation ?? 'addition') {
                                            'subtraction' => 'Subtraction',
                                            default => 'Addition',
                                        };
                                    @endphp
                                    {{ $opSymbol }} {{ $opLabel }} • {{ $result->created_at->format('M j, Y g:i A') }}
                                </flux:text>
                            </div>
                            <div class="text-right">
                                <flux:badge color="green" size="lg">
                                    {{ $result->formatted_time }}
                                </flux:badge>
                            </div>
                        </div>
                    @endforeach
                </div>
            </flux:card>
        @endif

        {{-- All Results --}}
        <flux:card>
            <flux:heading size="lg" class="mb-4">All Quiz Attempts</flux:heading>

            @if ($this->results->total() === 0)
                <div class="text-center py-12">
                    <div class="text-6xl mb-4">+</div>
                    <flux:text class="text-zinc-500">No quiz attempts yet!</flux:text>
                    <div class="mt-4">
                        <flux:button href="{{ route('home') }}" variant="primary">
                            Take Your First Quiz
                        </flux:button>
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-zinc-200 dark:border-zinc-700">
                                <th class="text-left py-3 px-2 font-medium text-zinc-500">Name</th>
                                <th class="text-center py-3 px-2 font-medium text-zinc-500">Type</th>
                                <th class="text-center py-3 px-2 font-medium text-zinc-500">Score</th>
                                <th class="text-center py-3 px-2 font-medium text-zinc-500">Time</th>
                                <th class="text-center py-3 px-2 font-medium text-zinc-500">Status</th>
                                <th class="text-right py-3 px-2 font-medium text-zinc-500">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->results as $result)
                                <tr class="border-b border-zinc-100 dark:border-zinc-800">
                                    <td class="py-3 px-2">
                                        <flux:text class="font-medium">{{ $result->player_name }}</flux:text>
                                    </td>
                                    <td class="py-3 px-2 text-center">
                                        @php
                                            $opSymbol = match($result->operation ?? 'addition') {
                                                'subtraction' => '−',
                                                default => '+',
                                            };
                                        @endphp
                                        <span class="text-xl">{{ $opSymbol }}</span>
                                    </td>
                                    <td class="py-3 px-2 text-center">
                                        <flux:text>
                                            {{ $result->correct_count }}/{{ $result->total_questions }}
                                        </flux:text>
                                    </td>
                                    <td class="py-3 px-2 text-center">
                                        <flux:badge
                                            color="{{ $result->completed && $result->correct_count === $result->total_questions ? 'green' : 'zinc' }}"
                                        >
                                            {{ $result->formatted_time }}
                                        </flux:badge>
                                    </td>
                                    <td class="py-3 px-2 text-center">
                                        @if ($result->completed && $result->correct_count === $result->total_questions)
                                            <flux:badge color="green">Perfect!</flux:badge>
                                        @elseif ($result->completed)
                                            <flux:badge color="blue">Completed</flux:badge>
                                        @else
                                            <flux:badge color="yellow">Time Up</flux:badge>
                                        @endif
                                    </td>
                                    <td class="py-3 px-2 text-right">
                                        <flux:text size="sm" class="text-zinc-500">
                                            {{ $result->created_at->format('M j, Y') }}
                                        </flux:text>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                @if ($this->results->hasPages())
                    <div class="mt-4 flex justify-center">
                        {{ $this->results->links() }}
                    </div>
                @endif
            @endif
        </flux:card>
    </div>
</div>
