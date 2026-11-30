<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** AI usage log and limits, and cached review summaries (S4-21). */
    public function up(): void
    {
        Schema::create('ai_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30); // assistant_parse | assistant_explain | assistant_more | review_summary
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->string('status', 20); // ok | invalid_output | provider_error | limited
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });

        Schema::create('movie_review_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movie_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('summary');
            $table->json('liked');
            $table->json('disliked');
            $table->unsignedSmallInteger('review_count');
            $table->string('reviews_hash', 64);
            $table->boolean('is_stale')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movie_review_summaries');
        Schema::dropIfExists('ai_requests');
    }
};
