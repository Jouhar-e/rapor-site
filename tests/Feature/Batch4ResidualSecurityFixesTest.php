<?php

use App\Filament\Pages\CetakRapot;
use App\Filament\Resources\Attendances\Pages\ManageAttendancePivot;
use App\Filament\Resources\Grades\Pages\ManageGrades;
use App\Filament\Resources\HomeroomNotes\Pages\ManageHomeroomNotePivot;
use App\Filament\Resources\LearnerExtracurriculars\Pages\ManageLearnerExtracurricularPivot;
use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Extracurricular;
use App\Models\Grade;
use App\Models\HomeroomTeacher;
use App\Models\Learner;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Services\ImportService;
use Database\Seeders\PermissionSeeder;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionMethod;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Role::findOrCreate('admin');
    Role::findOrCreate('tutor');
});

it('membatasi import transaksi milik tutor ke kelas binaan dan menolak pembaruan nilai locked', function () {
    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $semester = Semester::factory()->create(['academic_year_id' => $year->id, 'is_active' => true]);
    $classA = Classes::factory()->create(['name' => 'Kelas A']);
    $classB = Classes::factory()->create(['name' => 'Kelas B']);

    $subjectA = Subject::factory()->create(['class_id' => $classA->id]);
    $subjectB = Subject::factory()->create(['class_id' => $classB->id]);
    $extra = Extracurricular::factory()->create();

    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    HomeroomTeacher::factory()->create(['user_id' => $tutor->id, 'class_id' => $classA->id, 'academic_year_id' => $year->id]);

    $learnerA = Learner::factory()->create();
    $learnerB = Learner::factory()->create();
    ClassLearner::factory()->create(['learner_id' => $learnerA->id, 'class_id' => $classA->id, 'academic_year_id' => $year->id]);
    ClassLearner::factory()->create(['learner_id' => $learnerB->id, 'class_id' => $classB->id, 'academic_year_id' => $year->id]);

    $this->actingAs($tutor);
    $service = app(ImportService::class);

    // 1. Tutor mencoba impor nilai siswa kelas lain & mapel kelas lain -> ditolak
    $gradeResult = $service->importGrades([
        [
            'learner_id' => $learnerB->id,
            'subject_id' => $subjectB->id,
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'task_score' => 85,
        ],
        [
            'learner_id' => $learnerA->id,
            'subject_id' => $subjectB->id,
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'task_score' => 85,
        ],
        [
            'learner_id' => $learnerA->id,
            'subject_id' => $subjectA->id,
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'task_score' => 88,
            'pts_score' => 88,
            'pas_score' => 88,
            'practice_score' => 88,
        ],
    ]);

    expect($gradeResult->imported)->toBe(1)
        ->and($gradeResult->skipped)->toBe(2)
        ->and($gradeResult->errors[0]['errors'])->toHaveKey('authorization')
        ->and($gradeResult->errors[1]['errors'])->toHaveKey('authorization');

    // 2. Nilai berstatus locked tidak boleh ditimpa lewat impor (baik oleh tutor maupun admin)
    $gradeA = Grade::where('learner_id', $learnerA->id)->where('subject_id', $subjectA->id)->firstOrFail();
    $gradeA->update(['status' => 'locked']);

    $lockedResult = $service->importGrades([[
        'learner_id' => $learnerA->id,
        'subject_id' => $subjectA->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
        'task_score' => 10,
        'pts_score' => 10,
        'pas_score' => 10,
        'practice_score' => 10,
    ]]);

    expect($lockedResult->updated)->toBe(0)
        ->and($lockedResult->skipped)->toBe(1)
        ->and($lockedResult->errors[0]['errors'])->toHaveKey('status')
        ->and((float) $gradeA->fresh()->task_score)->toBe(88.0);

    // 3. Presensi, catatan wali, & ekstrakurikuler hanya menerima siswa kelas A
    $attendanceResult = $service->importAttendances([
        ['learner_id' => $learnerB->id, 'academic_year_id' => $year->id, 'semester_id' => $semester->id, 'sick' => 1],
        ['learner_id' => $learnerA->id, 'academic_year_id' => $year->id, 'semester_id' => $semester->id, 'sick' => 2],
    ]);
    expect($attendanceResult->imported)->toBe(1)->and($attendanceResult->skipped)->toBe(1);

    $noteResult = $service->importHomeroomNotes([
        ['learner_id' => $learnerB->id, 'academic_year_id' => $year->id, 'semester_id' => $semester->id, 'note' => 'X'],
        ['learner_id' => $learnerA->id, 'academic_year_id' => $year->id, 'semester_id' => $semester->id, 'note' => 'Baik'],
    ]);
    expect($noteResult->imported)->toBe(1)->and($noteResult->skipped)->toBe(1);

    $extraResult = $service->importExtracurriculars([
        ['learner_id' => $learnerB->id, 'extracurricular_id' => $extra->id, 'academic_year_id' => $year->id, 'semester_id' => $semester->id, 'predicate' => 'A'],
        ['learner_id' => $learnerA->id, 'extracurricular_id' => $extra->id, 'academic_year_id' => $year->id, 'semester_id' => $semester->id, 'predicate' => 'A'],
    ]);
    expect($extraResult->imported)->toBe(1)->and($extraResult->skipped)->toBe(1);
});

it('membatasi CetakRapot ke kelas binaan tutor meskipun memiliki report.view', function () {
    $this->seed(PermissionSeeder::class);

    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $semester = Semester::factory()->create(['academic_year_id' => $year->id, 'is_active' => true]);
    $classA = Classes::factory()->create(['name' => 'Kelas Wali A']);
    $classB = Classes::factory()->create(['name' => 'Kelas Lain B']);

    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    $tutor->givePermissionTo('report.view');
    HomeroomTeacher::factory()->create(['user_id' => $tutor->id, 'class_id' => $classA->id, 'academic_year_id' => $year->id]);

    $learnerA = Learner::factory()->create(['name' => 'Siswa A']);
    $learnerB = Learner::factory()->create(['name' => 'Siswa B']);
    $clA = ClassLearner::factory()->create(['learner_id' => $learnerA->id, 'class_id' => $classA->id, 'academic_year_id' => $year->id]);
    $clB = ClassLearner::factory()->create(['learner_id' => $learnerB->id, 'class_id' => $classB->id, 'academic_year_id' => $year->id]);

    $this->actingAs($tutor);

    Livewire::test(CetakRapot::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$clA])
        ->assertCanNotSeeTableRecords([$clB]);

    $page = new CetakRapot;
    $page->filters = ['academic_year_id' => $year->id, 'semester_id' => $semester->id];

    expect(fn () => $page->cetakPerorangan($clB))->toThrow(HttpException::class)
        ->and(fn () => $page->cetakMassal(collect([$clA, $clB])))->toThrow(HttpException::class);
});

it('menjaga isolasi lintas tahun pada getPivotQuery dan mengosongkan opsi kelas bagi tutor tanpa rombel', function () {
    $this->seed(PermissionSeeder::class);

    $year1 = AcademicYear::factory()->create(['name' => '2024/2025', 'is_active' => false, 'is_archived' => false]);
    $year2 = AcademicYear::factory()->create(['name' => '2025/2026', 'is_active' => true, 'is_archived' => false]);
    $semester2 = Semester::factory()->create(['academic_year_id' => $year2->id, 'is_active' => true]);

    $classA = Classes::factory()->create(['name' => 'Kelas Lama A']);
    $classB = Classes::factory()->create(['name' => 'Kelas Baru B']);

    $learner = Learner::factory()->create();
    ClassLearner::factory()->create(['learner_id' => $learner->id, 'class_id' => $classA->id, 'academic_year_id' => $year1->id]);
    ClassLearner::factory()->create(['learner_id' => $learner->id, 'class_id' => $classB->id, 'academic_year_id' => $year2->id]);

    $subject = Subject::factory()->create(['class_id' => $classB->id]);
    Grade::factory()->create([
        'learner_id' => $learner->id,
        'subject_id' => $subject->id,
        'academic_year_id' => $year2->id,
        'semester_id' => $semester2->id,
        'final_score' => 92,
    ]);

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $manageGrades = new ManageGrades;
    $manageGrades->class_id = $classA->id;
    $manageGrades->academic_year_id = null;
    $manageGrades->semester_id = $semester2->id;
    $pivotQuery = (new ReflectionMethod(ManageGrades::class, 'getPivotQuery'))->invoke($manageGrades);

    expect($pivotQuery->count())->toBe(0);

    // Tutor tanpa kelas binaan melihat dropdown kelas kosong pada filterForm()
    $tutorWithoutClass = User::factory()->create();
    $tutorWithoutClass->assignRole('tutor');
    $this->actingAs($tutorWithoutClass);

    foreach ([
        ManageGrades::class,
        ManageAttendancePivot::class,
        ManageHomeroomNotePivot::class,
        ManageLearnerExtracurricularPivot::class,
    ] as $pageClass) {
        $page = new $pageClass;
        $schema = $page->filterForm(Schema::make($page));
        $classField = collect($schema->getComponents())->first(fn ($c) => method_exists($c, 'getName') && $c->getName() === 'class_id');

        expect($classField)->not->toBeNull()
            ->and($classField->getOptions())->toBe([]);
    }
});
