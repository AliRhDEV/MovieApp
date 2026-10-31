<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL can commit each schema change separately, so validate first.
        if (DB::table('user_follows')->whereColumn('follower_id', 'following_id')->exists()) {
            throw new RuntimeException('Remove self-follow rows from user_follows before running this migration.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
            $table->string('avatar')->nullable();
            $table->boolean('is_blocked')->default(false);
            $table->string('provider', 40)->nullable();
            $table->string('provider_id')->nullable();
            $table->unique(['provider', 'provider_id']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->boolean('is_hidden')->default(false);
        });
        DB::table('reviews')->where('moderation_status', 'hidden')->update(['is_hidden' => true]);

        Schema::table('watchlist_items', function (Blueprint $table) {
            $table->dateTime('watched_at')->nullable();
        });

        Schema::create('review_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('review_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'review_id']);
        });

        // Laravel's standard database notification schema for the Notifiable trait.
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE user_follows ADD CONSTRAINT user_follows_no_self CHECK (follower_id <> following_id)');
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::unprepared("CREATE TRIGGER user_follows_no_self_insert BEFORE INSERT ON user_follows WHEN NEW.follower_id = NEW.following_id BEGIN SELECT RAISE(ABORT, 'Cannot follow yourself'); END");
            DB::unprepared("CREATE TRIGGER user_follows_no_self_update BEFORE UPDATE ON user_follows WHEN NEW.follower_id = NEW.following_id BEGIN SELECT RAISE(ABORT, 'Cannot follow yourself'); END");
        }
    }

    public function down(): void
    {
        // A rollback cannot restore a required password for social-only accounts.
        if (DB::table('users')->whereNull('password')->exists()) {
            throw new RuntimeException('Set passwords for social-only users before rolling back this migration.');
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE user_follows DROP CHECK user_follows_no_self');
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS user_follows_no_self_insert');
            DB::unprepared('DROP TRIGGER IF EXISTS user_follows_no_self_update');
        }

        Schema::dropIfExists('notifications');
        Schema::dropIfExists('review_likes');

        Schema::table('watchlist_items', fn (Blueprint $table) => $table->dropColumn('watched_at'));
        Schema::table('reviews', fn (Blueprint $table) => $table->dropColumn('is_hidden'));

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['provider', 'provider_id']);
            $table->dropColumn(['avatar', 'is_blocked', 'provider', 'provider_id']);
            $table->string('password')->nullable(false)->change();
        });
    }
};
