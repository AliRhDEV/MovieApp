<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('bio')->nullable();
            $table->string('avatar_path')->nullable();
            $table->boolean('is_profile_public')->default(true);
            $table->boolean('show_activity')->default(true);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->string('moderation_status', 20)->default('visible');
            $table->string('sentiment', 20)->nullable();
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('moderated_at')->nullable();
            $table->index(['moderation_status', 'created_at']);
        });

        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 40);
            $table->string('provider_user_id');
            $table->timestamps();
            $table->unique(['provider', 'provider_user_id']);
            $table->unique(['user_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_accounts');

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropIndex(['moderation_status', 'created_at']);
            $table->dropConstrainedForeignId('moderated_by');
            $table->dropColumn(['moderation_status', 'sentiment', 'moderated_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['bio', 'avatar_path', 'is_profile_public', 'show_activity']);
        });
    }
};
