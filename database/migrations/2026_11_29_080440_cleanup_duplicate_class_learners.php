<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('class_learners')
            ->select('academic_year_id', 'learner_id')
            ->groupBy('academic_year_id', 'learner_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            $ids = DB::table('class_learners')
                ->where('academic_year_id', $duplicate->academic_year_id)
                ->where('learner_id', $duplicate->learner_id)
                ->orderByDesc('id')
                ->pluck('id');

            DB::table('class_learners')
                ->whereIn('id', $ids->slice(1)->all())
                ->delete();
        }
    }

    public function down(): void
    {
        // Duplikat yang dibuang tidak dapat dikembalikan.
    }
};
