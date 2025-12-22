<?php

use App\Models\QuizResult;

test('accuracy percentage is calculated correctly', function () {
    $result = new QuizResult([
        'correct_count' => 85,
        'total_questions' => 100,
    ]);

    expect($result->accuracy_percentage)->toBe(85.0);
});

test('accuracy percentage handles zero total questions', function () {
    $result = new QuizResult([
        'correct_count' => 0,
        'total_questions' => 0,
    ]);

    expect($result->accuracy_percentage)->toBe(0.0);
});

test('accuracy percentage rounds to one decimal', function () {
    $result = new QuizResult([
        'correct_count' => 33,
        'total_questions' => 100,
    ]);

    expect($result->accuracy_percentage)->toBe(33.0);
});

test('formatted time displays correctly for minutes and seconds', function () {
    $result = new QuizResult([
        'time_taken_seconds' => 185, // 3:05
    ]);

    expect($result->formatted_time)->toBe('3:05');
});

test('formatted time displays correctly for under one minute', function () {
    $result = new QuizResult([
        'time_taken_seconds' => 45,
    ]);

    expect($result->formatted_time)->toBe('0:45');
});

test('formatted time pads seconds with zero', function () {
    $result = new QuizResult([
        'time_taken_seconds' => 63, // 1:03
    ]);

    expect($result->formatted_time)->toBe('1:03');
});
