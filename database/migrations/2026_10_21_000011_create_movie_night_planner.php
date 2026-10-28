<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movie_nights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->dateTime('starts_at');
            $table->string('location')->nullable();
            $table->string('meeting_url')->nullable();
            $table->foreignId('selected_movie_id')->nullable()->constrained('movies')->nullOnDelete();
            $table->string('status', 20)->default('planning');
            $table->timestamps();
            $table->index(['host_user_id', 'starts_at']);
        });

        Schema::create('movie_night_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movie_night_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('response', 20)->default('pending');
            $table->dateTime('responded_at')->nullable();
            $table->timestamps();
            $table->unique(['movie_night_id', 'user_id']);
        });

        Schema::create('movie_night_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movie_night_id')->constrained()->cascadeOnDelete();
            $table->foreignId('movie_id')->constrained()->cascadeOnDelete();
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['movie_night_id', 'movie_id']);
        });

        Schema::create('movie_night_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movie_night_participant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('movie_night_candidate_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique('movie_night_participant_id'); // one current vote per participant
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movie_night_votes');
        Schema::dropIfExists('movie_night_candidates');
        Schema::dropIfExists('movie_night_participants');
        Schema::dropIfExists('movie_nights');
    }
};
