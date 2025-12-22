<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\QuizResult>
 */
class QuizResultFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $totalQuestions = 100;
        $correctCount = fake()->numberBetween(70, 100);

        return [
            'player_name' => fake()->firstName(),
            'operation' => fake()->randomElement(['addition', 'subtraction']),
            'correct_count' => $correctCount,
            'total_questions' => $totalQuestions,
            'time_taken_seconds' => fake()->numberBetween(120, 300),
            'completed' => $correctCount === $totalQuestions,
            'wrong_answers' => [],
        ];
    }
}
