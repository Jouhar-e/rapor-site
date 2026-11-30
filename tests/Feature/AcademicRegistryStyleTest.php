<?php

use App\Filament\Resources\Attendances\Pages\ManageAttendancePivot;
use App\Filament\Resources\Grades\Pages\ManageGradePivot;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Grade;
use App\Models\Learner;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin');
    Permission::findOrCreate('grade.view');
    Permission::findOrCreate('attendance.view');

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $admin->givePermissionTo(['grade.view', 'attendance.view']);

    $this->actingAs($admin);
});

it('menampilkan badge kelengkapan dan angka mono pada rekap nilai', function () {
    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $semester = Semester::factory()->create([
        'academic_year_id' => $year->id,
        'is_active' => true,
    ]);
    $class = Classes::factory()->create();
    $subject = Subject::factory()->create(['class_id' => $class->id]);
    $learner = Learner::factory()->create();

    ClassLearner::factory()->create([
        'learner_id' => $learner->id,
        'class_id' => $class->id,
        'academic_year_id' => $year->id,
    ]);

    Grade::factory()->create([
        'learner_id' => $learner->id,
        'subject_id' => $subject->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
        'final_score' => 82,
        'status' => 'published',
    ]);

    Livewire::test(ManageGradePivot::class)
        ->set('class_id', $class->id)
        ->assertSeeHtml('rapor-registry-page')
        ->assertSeeHtml('rapor-metric')
        ->assertSeeHtml('rapor-status-badge')
        ->assertSeeHtml('rapor-status--tuntas')
        ->assertSee('Tuntas');
});

it('membedakan badge tuntas dan belum tuntas pada rekap presensi', function () {
    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $semester = Semester::factory()->create([
        'academic_year_id' => $year->id,
        'is_active' => true,
    ]);
    $class = Classes::factory()->create();

    $tuntas = Learner::factory()->create(['name' => 'Siswa Tuntas']);
    $belumTuntas = Learner::factory()->create(['name' => 'Siswa Belum Tuntas']);

    foreach ([$tuntas, $belumTuntas] as $learner) {
        ClassLearner::factory()->create([
            'learner_id' => $learner->id,
            'class_id' => $class->id,
            'academic_year_id' => $year->id,
        ]);
    }

    Attendance::factory()->create([
        'learner_id' => $tuntas->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
        'sick' => 1,
        'permission' => 0,
        'absent' => 0,
    ]);
    Attendance::factory()->create([
        'learner_id' => $belumTuntas->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
        'sick' => 0,
        'permission' => 0,
        'absent' => 2,
    ]);

    Livewire::test(ManageAttendancePivot::class)
        ->set('class_id', $class->id)
        ->assertSeeHtml('rapor-registry-page')
        ->assertSeeHtml('rapor-metric')
        ->assertSeeHtml('rapor-status--tuntas')
        ->assertSeeHtml('rapor-status--belum')
        ->assertSee('Belum Tuntas');
});
