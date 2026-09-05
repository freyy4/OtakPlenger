<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contents', function (Blueprint $table) {
            $table->unsignedBigInteger('tiktok_views')->default(0)->after('tiktok_link');
            $table->unsignedBigInteger('tiktok_likes')->default(0)->after('tiktok_views');
            $table->unsignedBigInteger('tiktok_comments')->default(0)->after('tiktok_likes');
            $table->unsignedBigInteger('tiktok_shares')->default(0)->after('tiktok_comments');
        });
    }

    public function down(): void
    {
        Schema::table('contents', function (Blueprint $table) {
            $table->dropColumn(['tiktok_views', 'tiktok_likes', 'tiktok_comments', 'tiktok_shares']);
        });
    }
};