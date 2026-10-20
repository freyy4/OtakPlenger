<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->date('video_edit_started_on')->nullable();
            $table->date('video_edit_finished_on')->nullable();
            $table->date('review_uploaded_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['video_edit_started_on', 'video_edit_finished_on', 'review_uploaded_on']);
        });
    }
};
