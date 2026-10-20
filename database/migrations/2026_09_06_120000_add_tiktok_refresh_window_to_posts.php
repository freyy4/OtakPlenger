<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->timestamp('tiktok_uploaded_at')->nullable()->index();
            $table->timestamp('auto_refresh_attempted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn(['tiktok_uploaded_at', 'auto_refresh_attempted_at']));
    }
};
