<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Final defense: actions the assistant proposed and the member confirmed or cancelled. */
    public function up(): void
    {
        Schema::create('ai_action_proposals', function (Blueprint $table) {
            $table->uuid('id')->primary(); // a random id: the confirm link cannot be guessed
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tool', 40); // add_to_watchlist | rate_movie | create_movie_night
            $table->json('arguments'); // checked arguments, used when the member confirms
            $table->string('summary', 300); // the question shown on the card
            $table->json('details')->nullable(); // posters, guests, place missing
            $table->string('status', 20)->default('pending'); // pending | confirmed | cancelled | expired | failed
            $table->timestamp('expires_at');
            $table->timestamp('decided_at')->nullable();
            $table->json('result')->nullable(); // success message and link, or the error
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_action_proposals');
    }
};
