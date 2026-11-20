<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movie_nights', function (Blueprint $table) {
            $table->text('description')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->dateTime('voting_closes_at')->nullable();
            $table->index(['status', 'starts_at']);
        });

        Schema::table('movie_night_participants', function (Blueprint $table) {
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['user_id', 'response']);
        });

        Schema::table('discussion_rooms', function (Blueprint $table) {
            $table->dateTime('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('last_message_at')->nullable();
            $table->index(['movie_id', 'is_public', 'last_message_at']);
        });

        Schema::create('discussion_room_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discussion_room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['discussion_room_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::table('discussion_messages', function (Blueprint $table) {
            $table->boolean('is_hidden')->default(false);
            $table->foreignId('hidden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('hidden_at')->nullable();
        });

        Schema::table('users', fn (Blueprint $table) => $table->timestamp('preferences_completed_at')->nullable());
        Schema::table('calendar_sync_events', fn (Blueprint $table) => $table->unsignedInteger('sequence')->default(0));

        Schema::table('reviews', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
            $table->index(['movie_id', 'is_hidden', 'sentiment']);
        });

        // Preserve historical rows and order rooms by the latest existing message.
        DB::table('discussion_rooms')->update([
            'last_message_at' => DB::raw('(SELECT MAX(created_at) FROM discussion_messages WHERE discussion_messages.discussion_room_id = discussion_rooms.id)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropIndex(['movie_id', 'is_hidden', 'sentiment']);
            $table->dropIndex(['user_id', 'created_at']);
        });
        Schema::table('calendar_sync_events', fn (Blueprint $table) => $table->dropColumn('sequence'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('preferences_completed_at'));
        Schema::table('discussion_messages', function (Blueprint $table) {
            $table->dropForeign(['hidden_by']);
            $table->dropColumn(['is_hidden', 'hidden_by', 'hidden_at']);
        });
        Schema::dropIfExists('discussion_room_members');
        Schema::table('discussion_rooms', function (Blueprint $table) {
            $table->dropIndex(['movie_id', 'is_public', 'last_message_at']);
            $table->dropForeign(['closed_by']);
            $table->dropColumn(['closed_at', 'closed_by', 'last_message_at']);
        });
        Schema::table('movie_night_participants', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'response']);
            $table->dropForeign(['invited_by']);
            $table->dropColumn('invited_by');
        });
        Schema::table('movie_nights', function (Blueprint $table) {
            $table->dropIndex(['status', 'starts_at']);
            $table->dropColumn(['description', 'cancelled_at', 'voting_closes_at']);
        });
    }
};
