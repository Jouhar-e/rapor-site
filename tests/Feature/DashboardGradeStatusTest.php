<?php

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Grade;
use App\Models\Learner;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

uses(LazilyRefreshDatabase::class);

it('allows an admin to open the dashboard when grades exist', function (): void {
    $academicYear = AcademicYear::factory()->create([
        'is_active' => true,
        'is_archived' => false,
    ]);
    $semester = Semester::factory()->create([
        'academic_year_id' => $academicYear->id,
        'is_active' => true,
    ]);
    $class = Classes::factory()->create();
    $learner = Learner::factory()->create();
    $subject = Subject::factory()->create([
        'class_id' => $class->id,
    ]);

    ClassLearner::factory()->create([
        'academic_year_id' => $academicYear->id,
        'class_id' => $class->id,
        'learner_id' => $learner->id,
    ]);
    Grade::factory()->create([
        'academic_year_id' => $academicYear->id,
        'semester_id' => $semester->id,
        'learner_id' => $learner->id,
        'subject_id' => $subject->id,
        'status' => 'draft',
    ]);

    DB::connection()->getPdo()->sqliteCreateFunction(
        'MONTH',
        static fn (mixed $date): ?int => filled($date) ? (int) date('n', strtotime($date)) : null,
    );

    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('admin'));

    $this->actingAs($admin)
        ->get('/admin')
        ->assertSuccessful();
});
