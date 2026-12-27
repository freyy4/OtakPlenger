<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_calendar_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->restrictOnDelete();
            $table->foreignId('connected_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('calendar_id')->default('primary');
            $table->text('access_token');
            $table->text('refresh_token')->nullable();
            $table->dateTime('expires_at');
            $table->timestamps();
            $table->unique('workspace_id');
        });

        Schema::create('content_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('editor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('editor_name_snapshot', 100);
            $table->string('parity', 5);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('google_event_id')->nullable();
            $table->string('google_sync_status', 20)->default('pending');
            $table->text('google_sync_error')->nullable();
            $table->dateTime('google_synced_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['workspace_id', 'branch_id', 'starts_on']);
            $table->index(['workspace_id', 'google_sync_status']);
            $table->unique(['workspace_id', 'google_event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_schedules');
        Schema::dropIfExists('google_calendar_connections');
    }
};
