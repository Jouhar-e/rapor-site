<?php

namespace Database\Seeders;

use App\Models\GradePredicate;
use Illuminate\Database\Seeder;

class GradePredicateSeeder extends Seeder
{
    public function run(): void
    {
        GradePredicate::updateOrCreate(
            ['predicate' => 'A'],
            [
                'min_score' => 90,
                'max_score' => 100,
                'description' => 'Memiliki kemampuan sangat baik dalam memahami materi.',
            ],
        );

        GradePredicate::updateOrCreate(
            ['predicate' => 'B'],
            [
                'min_score' => 75,
                'max_score' => 89,
                'description' => 'Memiliki kemampuan baik dalam memahami materi.',
            ],
        );

        GradePredicate::updateOrCreate(
            ['predicate' => 'C'],
            [
                'min_score' => 60,
                'max_score' => 74,
                'description' => 'Memiliki kemampuan cukup dalam memahami materi.',
            ],
        );

        GradePredicate::updateOrCreate(
            ['predicate' => 'D'],
            [
                'min_score' => 0,
                'max_score' => 59,
                'description' => 'Memerlukan bimbingan lebih lanjut.',
            ],
        );
    }
}
