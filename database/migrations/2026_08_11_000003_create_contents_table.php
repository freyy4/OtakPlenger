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
        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('editor_id')->constrained('editors')->cascadeOnDelete();
            $table->string('title');
            $table->string('song_name')->nullable();
            $table->string('tiktok_account')->nullable();
            
            $table->enum('status', ['RAW_RECEIVED', 'ON_PROCESS', 'IN_REVIEW', 'STOCK', 'UPLOADED'])
                  ->default('RAW_RECEIVED');
            
            $table->date('raw_material_received_at')->nullable();
            $table->date('edit_started_at')->nullable();
            $table->date('edit_finished_at')->nullable();
            $table->date('review_uploaded_at')->nullable();
            $table->date('acc_at')->nullable();
            $table->date('scheduled_upload_at')->nullable();
            $table->date('uploaded_at')->nullable();
            
            $table->string('process_note')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contents');
    }
};
