<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discussion_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('movie_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->boolean('is_public')->default(true);
            $table->timestamps();
        });

        Schema::create('discussion_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discussion_room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['discussion_room_id', 'created_at']);
        });

        Schema::create('calendar_sync_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('movie_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('movie_night_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider', 40);
            $table->string('external_event_id')->nullable();
            $table->dateTime('starts_at');
            $table->timestamps();
            $table->unique(['user_id', 'provider', 'external_event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_sync_events');
        Schema::dropIfExists('discussion_messages');
        Schema::dropIfExists('discussion_rooms');
    }
};
