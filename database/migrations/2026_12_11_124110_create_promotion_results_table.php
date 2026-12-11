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
        Schema::create('promotion_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('promotion_mapping_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->constrained()->restrictOnDelete();
            $table->foreignId('target_academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->string('status');
            $table->timestamps();

            $table->unique(['promotion_mapping_id', 'learner_id']);
            $table->index(['status', 'target_academic_year_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promotion_results');
    }
};
