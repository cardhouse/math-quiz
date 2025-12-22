<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuizResult extends Model
{
    /** @use HasFactory<\Database\Factories\QuizResultFactory> */
    use HasFactory;

    protected $fillable = [
        'player_name',
        'operation',
        'correct_count',
        'total_questions',
        'time_taken_seconds',
        'completed',
        'wrong_answers',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'completed' => 'boolean',
            'wrong_answers' => 'array',
        ];
    }

    public function getAccuracyPercentageAttribute(): float
    {
        if ($this->total_questions === 0) {
            return 0;
        }

        return round(($this->correct_count / $this->total_questions) * 100, 1);
    }

    public function getFormattedTimeAttribute(): string
    {
        $minutes = floor($this->time_taken_seconds / 60);
        $seconds = $this->time_taken_seconds % 60;

        return sprintf('%d:%02d', $minutes, $seconds);
    }
}
