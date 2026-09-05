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
        Schema::create('live_boosters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            
            $table->string('host_name');
            $table->string('time_slot')->nullable(); // Contoh: 13:00-14:30
            $table->enum('day_type', ['EVEN', 'ODD']); // Genap / Ganjil
            $table->date('booster_date');
            
            // Financials
            $table->decimal('booster_nominal', 12, 2)->default(0);
            $table->decimal('wallet_before', 12, 2)->nullable();
            $table->decimal('wallet_after', 12, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('live_boosters');
    }
};
