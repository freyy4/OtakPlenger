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
        Schema::create('content_boosters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_id')->constrained('contents')->cascadeOnDelete();
            
            $table->date('booster_scheduled_at')->nullable();
            $table->string('booster_type')->nullable(); 
            $table->string('funding_source')->nullable();
            
            // Financials
            $table->decimal('nominal_views', 12, 2)->default(0);
            $table->decimal('nominal_likes', 12, 2)->default(0);
            $table->decimal('total_nominal', 12, 2)->default(0);
            $table->decimal('wallet_before', 12, 2)->nullable();
            $table->decimal('wallet_after', 12, 2)->nullable();
            
            // Performance Metrics
            $table->integer('views_before')->default(0);
            $table->integer('views_after')->default(0);
            $table->integer('likes_before')->default(0);
            $table->integer('likes_after')->default(0);
            $table->integer('comments_before')->default(0);
            $table->integer('comments_after')->default(0);
            
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_boosters');
    }
};
