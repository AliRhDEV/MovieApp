<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->string('backdrop_path')->nullable();
            $table->string('trailer_url')->nullable();
            $table->string('original_language', 10)->nullable();
            $table->unsignedInteger('tmdb_vote_count')->nullable();
            $table->decimal('tmdb_popularity', 12, 3)->nullable();
        });

        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tmdb_id')->nullable()->unique();
            $table->string('name');
            $table->string('profile_path')->nullable();
            $table->timestamps();
            $table->index('name');
        });

        Schema::create('movie_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movie_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->string('credit_type', 20); // actor or director
            $table->string('character_name')->nullable();
            $table->unsignedSmallInteger('cast_order')->nullable();
            $table->string('tmdb_credit_id')->nullable()->unique();
            $table->timestamps();
            $table->index(['movie_id', 'credit_type']);
        });

        Schema::create('user_genre_preferences', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'genre_id']);
        });

        Schema::create('user_person_preferences', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->primary(['user_id', 'person_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_person_preferences');
        Schema::dropIfExists('user_genre_preferences');
        Schema::dropIfExists('movie_credits');
        Schema::dropIfExists('people');

        Schema::table('movies', function (Blueprint $table) {
            $table->dropColumn([
                'backdrop_path', 'trailer_url', 'original_language',
                'tmdb_vote_count', 'tmdb_popularity',
            ]);
        });
    }
};
