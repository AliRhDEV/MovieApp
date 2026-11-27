<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movie_list_collaborators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movie_list_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['movie_list_id', 'user_id']);
        });

        Schema::table('movie_list_items', function (Blueprint $table) {
            // Who added this movie (S3-36 FR-4); null once that member's account is gone (BR-3).
            $table->foreignId('added_by')->nullable()->after('movie_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('movie_list_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('added_by');
        });

        Schema::dropIfExists('movie_list_collaborators');
    }
};
