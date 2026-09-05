<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contents', function (Blueprint $table) {
            if (!Schema::hasColumn('contents', 'edited_at')) {
                $table->timestamp('edited_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('contents', 'review_uploaded_at')) {
                $table->timestamp('review_uploaded_at')->nullable();
            }
            if (!Schema::hasColumn('contents', 'approved_at')) {
                $table->timestamp('approved_at')->nullable();
            }
            if (!Schema::hasColumn('contents', 'uploaded_at')) {
                $table->timestamp('uploaded_at')->nullable();
            }
            if (!Schema::hasColumn('contents', 'is_uploaded')) {
                $table->boolean('is_uploaded')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('contents', function (Blueprint $table) {
            $columns = ['edited_at', 'review_uploaded_at', 'approved_at', 'uploaded_at', 'is_uploaded'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('contents', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};