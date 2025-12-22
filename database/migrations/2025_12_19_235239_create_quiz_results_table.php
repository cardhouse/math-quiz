<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('quiz_results', function (Blueprint $table) {
            $table->id();
            $table->string('player_name')->default('Player');
            $table->unsignedInteger('correct_count');
            $table->unsignedInteger('total_questions')->default(100);
            $table->unsignedInteger('time_taken_seconds');
            $table->boolean('completed')->default(false);
            $table->json('wrong_answers')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quiz_results');
    }
};
