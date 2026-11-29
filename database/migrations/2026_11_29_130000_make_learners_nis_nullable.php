<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('learners', function (Blueprint $table): void {
            $table->string('nis')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('learners')->whereNull('nis')->exists()) {
            throw new RuntimeException('Tidak dapat membatalkan migrasi: masih ada peserta didik tanpa NIS.');
        }

        Schema::table('learners', function (Blueprint $table): void {
            $table->string('nis')->change();
        });
    }
};
