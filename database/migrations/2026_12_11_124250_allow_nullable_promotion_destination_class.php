<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('promotion_mappings', function (Blueprint $table): void {
            $table->dropForeign(['destination_class_id']);
            $table->unsignedBigInteger('destination_class_id')->nullable()->change();
            $table->foreign('destination_class_id')
                ->references('id')
                ->on('classes')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('promotion_mappings', function (Blueprint $table): void {
            $table->dropForeign(['destination_class_id']);
        });

        DB::table('promotion_mappings')
            ->whereNull('destination_class_id')
            ->update(['destination_class_id' => DB::raw('source_class_id')]);

        Schema::table('promotion_mappings', function (Blueprint $table): void {
            $table->unsignedBigInteger('destination_class_id')->nullable(false)->change();
            $table->foreign('destination_class_id')
                ->references('id')
                ->on('classes')
                ->restrictOnDelete();
        });
    }
};
