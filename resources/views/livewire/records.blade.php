<?php

use App\Enums\Operation;
use App\Models\QuizResult;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';

    public string $operationFilter = '';

    public string $sortBy = 'date';

    public string $sortDirection = 'desc';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedOperationFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSortBy(): void
    {
        $this->resetPage();
    }

    public function updatedSortDirection(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->operationFilter = '';
        $this->sortBy = 'date';
        $this->sortDirection = 'desc';
        $this->resetPage();
    }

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
        $query = QuizResult::query();

        // Apply search filter
        if ($this->search !== '') {
            $query->where('player_name', 'like', '%'.$this->search.'%');
        }

        // Apply operation filter
        if ($this->operationFilter !== '') {
            $query->where('operation', $this->operationFilter);
        }

        // Apply sorting
        if ($this->sortBy === 'date') {
            $query->orderBy('created_at', $this->sortDirection);
        } elseif ($this->sortBy === 'score') {
            // Sort by correct answers (descending), then by time (ascending)
            if ($this->sortDirection === 'desc') {
                $query->orderBy('correct_count', 'desc')
                    ->orderBy('time_taken_seconds', 'asc');
            } else {
                $query->orderBy('correct_count', 'asc')
                    ->orderBy('time_taken_seconds', 'desc');
            }
        }

        return $query->paginate(10);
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
                                        $op = Operation::from($result->operation ?? 'addition');
                                    @endphp
                                    {{ $op->symbol() }} {{ $op->label() }} • {{ $result->created_at->format('M j, Y g:i A') }}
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

            {{-- Filters --}}
            <div class="mb-6 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    {{-- Search --}}
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        placeholder="Search by player name..."
                        icon="magnifying-glass"
                    />

                    {{-- Operation Filter --}}
                    <flux:select wire:model.live="operationFilter" placeholder="All Operations">
                        <option value="">All Operations</option>
                        @foreach (App\Enums\Operation::cases() as $operation)
                            <option value="{{ $operation->value }}">{{ $operation->symbol() }} {{ $operation->label() }}</option>
                        @endforeach
                    </flux:select>

                    {{-- Sort By --}}
                    <flux:select wire:model.live="sortBy">
                        <option value="date">Sort by Date</option>
                        <option value="score">Sort by Score</option>
                    </flux:select>

                    {{-- Sort Direction --}}
                    <flux:select wire:model.live="sortDirection">
                        <option value="desc">{{ $sortBy === 'date' ? 'Newest First' : 'Best First' }}</option>
                        <option value="asc">{{ $sortBy === 'date' ? 'Oldest First' : 'Worst First' }}</option>
                    </flux:select>
                </div>

                {{-- Active Filters & Clear Button --}}
                @if ($search !== '' || $operationFilter !== '' || $sortBy !== 'date' || $sortDirection !== 'desc')
                    <div class="flex items-center gap-2 flex-wrap">
                        <flux:text size="sm" class="text-zinc-500">Active filters:</flux:text>

                        @if ($search !== '')
                            <flux:badge color="blue">
                                Search: "{{ $search }}"
                            </flux:badge>
                        @endif

                        @if ($operationFilter !== '')
                            <flux:badge color="purple">
                                {{ App\Enums\Operation::from($operationFilter)->label() }}
                            </flux:badge>
                        @endif

                        @if ($sortBy !== 'date' || $sortDirection !== 'desc')
                            <flux:badge color="green">
                                {{ $sortBy === 'date' ? 'Date' : 'Score' }} ({{ $sortDirection === 'desc' ? 'High to Low' : 'Low to High' }})
                            </flux:badge>
                        @endif

                        <flux:button wire:click="clearFilters" variant="ghost" size="sm">
                            Clear All Filters
                        </flux:button>
                    </div>
                @endif
            </div>

            @if ($this->results->total() === 0)
                <div class="text-center py-12">
                    @if ($search !== '' || $operationFilter !== '')
                        <div class="text-6xl mb-4">🔍</div>
                        <flux:text class="text-zinc-500">No results found matching your filters.</flux:text>
                        <div class="mt-4">
                            <flux:button wire:click="clearFilters" variant="primary">
                                Clear Filters
                            </flux:button>
                        </div>
                    @else
                        <div class="text-6xl mb-4">+</div>
                        <flux:text class="text-zinc-500">No quiz attempts yet!</flux:text>
                        <div class="mt-4">
                            <flux:button href="{{ route('home') }}" variant="primary">
                                Take Your First Quiz
                            </flux:button>
                        </div>
                    @endif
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
                                            $op = Operation::from($result->operation ?? 'addition');
                                        @endphp
                                        <span class="text-xl">{{ $op->symbol() }}</span>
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
