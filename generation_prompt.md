# Math Quiz App Generation Prompt

Create a Laravel 12 math quiz application for a second-grader to practice addition. The app should use Livewire Volt (class-based), Flux UI Pro components, Alpine.js for client-side interactivity, and Tailwind CSS v4.

## Core Requirements

### Quiz Functionality
- Present 100 single-digit addition problems (0-9 + 0-9)
- 5-minute countdown timer to complete all problems
- Show one problem at a time with large, child-friendly display
- Custom number pad (0-9) with backspace and submit buttons
- Track correct/incorrect answers
- End quiz when either: all 100 questions answered OR time expires

### Results & Records
- Show results screen with: questions answered, correct count, time taken
- Display list of incorrect answers with the correct solutions for practice
- Save all quiz attempts to database
- Records page with leaderboard (top 5 fastest perfect scores) and paginated history
- "Clear All" button to reset records (no individual delete buttons)

## Technical Requirements

### Performance (Critical)
- Timer must run entirely in Alpine.js (no backend calls during countdown)
- Number pad input handled in Alpine.js (no backend calls on button taps)
- Only call backend when: starting quiz, submitting each answer, time expires
- This reduces ~400+ backend calls to ~102 per quiz session

### Database Schema
```
quiz_results:
- id (primary key)
- player_name (string, default: 'Player')
- correct_count (unsigned int)
- total_questions (unsigned int, default: 100)
- time_taken_seconds (unsigned int)
- completed (boolean) - true if all 100 answered, false if time expired
- wrong_answers (JSON) - array of {question, userAnswer, correctAnswer}
- timestamps
```

### Model Accessors
- `accuracy_percentage` - calculated percentage score
- `formatted_time` - display as M:SS format

### Volt Component Structure

**Quiz Component** (`resources/views/livewire/quiz.blade.php`):
- Screen-based state machine: 'start' → 'quiz' → 'results'
- Properties: playerName, currentQuestion, questions[], correctCount, wrongAnswers[], timeTaken
- Methods: startQuiz(), submitAnswer(string $answer), timeUp(), finishQuiz(), playAgain()
- Validation: playerName max 50 characters using `#[Validate]` attribute

**Alpine.js Integration**:
```javascript
x-data="{
    answer: '',
    timeRemaining: 300,
    timerInterval: null,
    formatTime(seconds) { /* M:SS format */ },
    appendNumber(num) { /* max 2 digits */ },
    backspace() { /* remove last digit */ },
    submit() { $wire.submitAnswer(this.answer); this.answer = ''; },
    handleKeydown(e) { /* 0-9, Backspace, Enter support */ },
    startTimer() { /* countdown, call $wire.timeUp() when zero */ },
    stopTimer() { /* clear interval */ }
}"
```

**Records Component** (`resources/views/livewire/records.blade.php`):
- Use `WithPagination` trait, 10 results per page
- Best times query: completed=true AND correct_count=100, ordered by time_taken_seconds
- clearAllRecords() method with confirmation

### CSS Configuration (app.css)
```css
@import 'tailwindcss';
@import '../../vendor/livewire/flux/dist/flux.css';

@source '../views';
@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';

@custom-variant dark (&:where(.dark, .dark *));

@theme {
    --font-sans: 'Inter', ui-sans-serif, system-ui, sans-serif;
}
```

### Layout Requirements
- Include `@fluxAppearance` in head and `@fluxScripts` before closing body
- Mobile-first responsive design
- Support dark mode
- Gradient background: `bg-gradient-to-br from-blue-50 to-purple-50 dark:from-zinc-900 dark:to-zinc-800`

### UI Components to Use
- `flux:card` for content containers
- `flux:input` for name entry
- `flux:button` for actions (variant="primary", "ghost", "danger")
- `flux:heading` and `flux:text` for typography
- `flux:badge` for timer display and status indicators
- Plain HTML buttons with Tailwind for number pad (to avoid Livewire overhead)

### Timer Display
- Show remaining time with color coding:
  - Green: > 2 minutes remaining
  - Yellow: 1-2 minutes remaining
  - Red: < 1 minute remaining
- Use Alpine `:class` binding for dynamic colors

### Quiz Screen Layout
1. Timer bar at top (small, unobtrusive)
2. Progress indicator (X/100) and progress bar
3. Large problem display in center (7xl-8xl font)
4. Answer display box showing current input
5. 3x4 number pad grid at bottom (1-9, backspace, 0, submit)

### Keyboard Support
- Number keys 0-9: append to answer
- Backspace: remove last digit
- Enter: submit answer
- Only active during quiz screen

### Routes
```php
Route::get('/', fn() => view('pages.quiz'))->name('home');
Route::get('/records', fn() => view('pages.records'))->name('records');
```

## Testing Requirements

Create comprehensive Pest tests covering:
- Page loading (quiz and records)
- Quiz start with/without player name
- Question generation (100 questions, valid 0-9 range)
- Correct/incorrect answer handling
- Quiz completion saves to database
- Time expiration handling
- Play again reset
- Input validation
- Records pagination and clearing
- Model accessors and casts

## File Structure
```
app/Models/QuizResult.php
database/migrations/*_create_quiz_results_table.php
database/factories/QuizResultFactory.php
resources/css/app.css
resources/views/
  components/layouts/app.blade.php
  livewire/
    quiz.blade.php
    records.blade.php
  pages/
    quiz.blade.php
    records.blade.php
routes/web.php
tests/
  Feature/QuizTest.php
  Unit/QuizResultTest.php
```

## Key Lessons Learned
1. Always import Flux CSS and add `@custom-variant dark` for dark mode to work
2. Use Alpine.js for any rapid UI updates to avoid Livewire overhead
3. Use plain HTML buttons instead of flux:button for number pad performance
4. Timer state should never sync to backend during countdown
5. Computed properties with database queries should be cached or paginated
6. Unit tests that use factories need database access (use Feature tests or RefreshDatabase)
