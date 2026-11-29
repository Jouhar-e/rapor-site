<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tutors', function (Blueprint $table): void {
            $table->string('nip')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('tutors')->whereNull('nip')->exists()) {
            throw new RuntimeException('Tidak dapat membatalkan migrasi: masih ada tutor tanpa NIP.');
        }

        Schema::table('tutors', function (Blueprint $table): void {
            $table->string('nip')->change();
        });
    }
};
