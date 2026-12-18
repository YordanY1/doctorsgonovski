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
        Schema::table('posts', function (Blueprint $table) {
            // Kept short on purpose: production runs MyISAM, whose 1000-byte key limit a
            // utf8mb4 varchar(255) unique index would exceed. Facebook ids are ~35 chars.
            $table->string('facebook_post_id', 100)->nullable()->unique()->after('external_url');
            $table->boolean('is_draft')->default(false)->after('published_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropUnique(['facebook_post_id']);
            $table->dropColumn(['facebook_post_id', 'is_draft']);
        });
    }
};
