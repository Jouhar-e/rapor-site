<?php

use App\Filament\Pages\ExportGrade;
use App\Filament\Pages\ManageGradingSettings;
use App\Filament\Pages\ManageSchoolProfile;
use App\Filament\Resources\Attendances\Pages\ManageAttendancePivot;
use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Filament\Resources\Classes\Pages\ManageClassLearners;
use App\Filament\Resources\Grades\Pages\ManageGradePivot;
use App\Filament\Resources\Grades\Pages\ManageGrades;
use App\Filament\Resources\HomeroomNotes\Pages\ManageHomeroomNotePivot;
use App\Filament\Resources\LearnerExtracurriculars\Pages\ManageLearnerExtracurricularPivot;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Grade;
use App\Models\HomeroomNote;
use App\Models\HomeroomTeacher;
use App\Models\Learner;
use App\Models\LearnerExtracurricular;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Tutor;
use App\Models\User;
use App\Services\ImportService;
use Database\Seeders\PermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use ReflectionMethod;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Role::findOrCreate('admin');
    Role::findOrCreate('tutor');
});

it('mencabut izin import tutor, learner, dan subject dari role tutor di seeder', function () {
    $this->seed(PermissionSeeder::class);

    $tutorRole = Role::findByName('tutor');

    expect($tutorRole->hasPermissionTo('import.tutor'))->toBeFalse()
        ->and($tutorRole->hasPermissionTo('import.learner'))->toBeFalse()
        ->and($tutorRole->hasPermissionTo('import.subject'))->toBeFalse()
        ->and($tutorRole->hasPermissionTo('import.grade'))->toBeTrue();
});

it('membatasi canAccessPanel hanya untuk role admin dan tutor', function () {
    $panel = Filament::getDefaultPanel();

    $plainUser = User::factory()->create();
    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    expect($plainUser->canAccessPanel($panel))->toBeFalse()
        ->and($tutor->canAccessPanel($panel))->toBeTrue()
        ->and($admin->canAccessPanel($panel))->toBeTrue();
});

it('menolak download template kelas lain bagi tutor dan mengizinkan kelas binaan sendiri', function () {
    $this->seed(PermissionSeeder::class);

    $classA = Classes::factory()->create();
    $classB = Classes::factory()->create();

    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    HomeroomTeacher::factory()->create(['user_id' => $tutor->id, 'class_id' => $classA->id]);

    $plainUser = User::factory()->create();

    $this->actingAs($plainUser)
        ->get(route('grade.template', ['class' => $classA->id]))
        ->assertForbidden();

    $this->actingAs($tutor)
        ->get(route('grade.template', ['class' => $classB->id]))
        ->assertForbidden();

    $this->actingAs($tutor)
        ->get(route('attendance.template', ['class' => $classB->id]))
        ->assertForbidden();

    $this->actingAs($tutor)
        ->get(route('homeroom-note.template', ['class' => $classB->id]))
        ->assertForbidden();

    $this->actingAs($tutor)
        ->get(route('extracurricular.template', ['class' => $classB->id]))
        ->assertForbidden();

    $this->actingAs($tutor)
        ->get(route('grade.template', ['class' => $classA->id]))
        ->assertSuccessful();
});

it('menamai file template nilai sesuai kelas yang dipilih', function () {
    $this->seed(PermissionSeeder::class);

    $class = Classes::factory()->create(['name' => 'Paket C / Kelas 12 A']);
    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    HomeroomTeacher::factory()->create(['user_id' => $tutor->id, 'class_id' => $class->id]);

    $this->actingAs($tutor)
        ->get(route('grade.template', ['class' => $class->id]))
        ->assertSuccessful()
        ->assertDownload('template-nilai-Paket_C_Kelas_12_A.xlsx');

    $this->actingAs($tutor)
        ->get(route('grade.template'))
        ->assertSuccessful()
        ->assertDownload('template-nilai.xlsx');
});

it('mencegah bypass class_id livewire oleh tutor pada halaman input dan rekap', function () {
    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $semester = Semester::factory()->create(['academic_year_id' => $year->id, 'is_active' => true]);

    $classA = Classes::factory()->create();
    $classB = Classes::factory()->create();

    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    HomeroomTeacher::factory()->create(['user_id' => $tutor->id, 'class_id' => $classA->id, 'academic_year_id' => $year->id]);

    $learnerB = Learner::factory()->create(['name' => 'Siswa Rahasia B']);
    ClassLearner::factory()->create(['learner_id' => $learnerB->id, 'class_id' => $classB->id, 'academic_year_id' => $year->id]);

    Grade::factory()->create([
        'learner_id' => $learnerB->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
    ]);
    Attendance::factory()->create([
        'learner_id' => $learnerB->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
    ]);
    HomeroomNote::factory()->create([
        'learner_id' => $learnerB->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
    ]);
    LearnerExtracurricular::factory()->create([
        'learner_id' => $learnerB->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
    ]);

    $this->actingAs($tutor);

    $manageGrades = new ManageGrades;
    $manageGrades->class_id = $classB->id;
    $accessible = (new ReflectionMethod(ManageGrades::class, 'getAccessibleClassIds'))->invoke($manageGrades);
    expect($accessible)->toBe([]);

    foreach ([
        ManageGradePivot::class,
        ManageAttendancePivot::class,
        ManageHomeroomNotePivot::class,
        ManageLearnerExtracurricularPivot::class,
    ] as $pivotClass) {
        $component = new $pivotClass;
        $component->class_id = $classB->id;
        $query = (new ReflectionMethod($pivotClass, 'getTableQuery'))->invoke($component);
        expect($query->count())->toBe(0);
    }
});

it('membatasi policy model akademik berdasarkan kelas binaan dan status locked', function () {
    $this->seed(PermissionSeeder::class);

    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $semester = Semester::factory()->create(['academic_year_id' => $year->id]);
    $classA = Classes::factory()->create();
    $classB = Classes::factory()->create();

    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    HomeroomTeacher::factory()->create(['user_id' => $tutor->id, 'class_id' => $classA->id, 'academic_year_id' => $year->id]);

    $learnerA = Learner::factory()->create();
    $learnerB = Learner::factory()->create();
    ClassLearner::factory()->create(['learner_id' => $learnerA->id, 'class_id' => $classA->id, 'academic_year_id' => $year->id]);
    ClassLearner::factory()->create(['learner_id' => $learnerB->id, 'class_id' => $classB->id, 'academic_year_id' => $year->id]);

    $gradeA = Grade::factory()->create([
        'learner_id' => $learnerA->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
        'status' => 'draft',
    ]);
    $gradeLocked = Grade::factory()->create([
        'learner_id' => $learnerA->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
        'status' => 'locked',
    ]);
    $gradeB = Grade::factory()->create([
        'learner_id' => $learnerB->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
        'status' => 'draft',
    ]);

    expect($tutor->can('update', $gradeA))->toBeTrue()
        ->and($tutor->can('update', $gradeLocked))->toBeFalse()
        ->and($tutor->can('view', $gradeB))->toBeFalse()
        ->and($tutor->can('update', $gradeB))->toBeFalse();

    $attendanceB = Attendance::factory()->create([
        'learner_id' => $learnerB->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
    ]);
    $noteB = HomeroomNote::factory()->create([
        'learner_id' => $learnerB->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
    ]);
    $extraB = LearnerExtracurricular::factory()->create([
        'learner_id' => $learnerB->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
    ]);

    expect($tutor->can('view', $attendanceB))->toBeFalse()
        ->and($tutor->can('view', $noteB))->toBeFalse()
        ->and($tutor->can('view', $extraB))->toBeFalse();
});

it('menolak export grade dan simpan profil/pengaturan tanpa hak akses', function () {
    $this->seed(PermissionSeeder::class);

    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $semester = Semester::factory()->create(['academic_year_id' => $year->id, 'is_active' => true]);
    $classA = Classes::factory()->create();
    $classB = Classes::factory()->create();
    $subjectB = Subject::factory()->create(['class_id' => $classB->id]);

    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    $tutor->givePermissionTo(['school-profile.view', 'grading-setting.view']);
    HomeroomTeacher::factory()->create(['user_id' => $tutor->id, 'class_id' => $classA->id, 'academic_year_id' => $year->id]);

    $this->actingAs($tutor);

    Livewire::test(ExportGrade::class)
        ->set('data.academic_year_id', $year->id)
        ->set('data.semester_id', $semester->id)
        ->set('data.class_id', $classB->id)
        ->set('data.subject_id', $subjectB->id)
        ->call('export')
        ->assertForbidden();

    Livewire::test(ManageSchoolProfile::class)
        ->call('save')
        ->assertForbidden();

    Livewire::test(ManageGradingSettings::class)
        ->call('save')
        ->assertForbidden();
});

it('memuat halaman ManageClassLearners tanpa crash relasi classes', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $admin->givePermissionTo(Permission::findOrCreate('class.view'));
    $this->actingAs($admin);

    $oldYear = AcademicYear::factory()->create(['is_active' => false, 'is_archived' => false]);
    $activeYear = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $oldClass = Classes::factory()->create(['name' => 'Kelas Lama']);
    $targetClass = Classes::factory()->create(['name' => 'Kelas Baru']);

    $learner = Learner::factory()->create(['status' => 'aktif']);
    ClassLearner::factory()->create([
        'learner_id' => $learner->id,
        'class_id' => $oldClass->id,
        'academic_year_id' => $oldYear->id,
    ]);

    $test = Livewire::test(ManageClassLearners::class, ['record' => $targetClass->id])
        ->assertSuccessful();

    expect($test->instance()->previousClassMap[$learner->id] ?? null)->toBe('Kelas Lama');
});

it('memfilter peserta didik dan aksi pindahkan semua berdasarkan kelas sebelumnya', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $admin->givePermissionTo(Permission::findOrCreate('class.view'));
    $this->actingAs($admin);

    $previousYear = AcademicYear::factory()->create([
        'name' => '2025/2026',
        'start_date' => '2025-07-01',
        'end_date' => '2026-06-30',
        'is_active' => false,
        'is_archived' => false,
    ]);
    $activeYear = AcademicYear::factory()->create([
        'name' => '2026/2027',
        'start_date' => '2026-07-01',
        'end_date' => '2027-06-30',
        'is_active' => true,
        'is_archived' => false,
    ]);
    $previousClassA = Classes::factory()->create(['name' => 'Kelas Lama A']);
    $previousClassB = Classes::factory()->create(['name' => 'Kelas Lama B']);
    $targetClass = Classes::factory()->create(['name' => 'Kelas Tujuan']);

    $learnerFromClassA = Learner::factory()->create(['name' => 'Peserta A', 'status' => 'aktif']);
    $learnerFromClassB = Learner::factory()->create(['name' => 'Peserta B', 'status' => 'aktif']);
    $learnerWithoutPreviousClass = Learner::factory()->create(['name' => 'Peserta C', 'status' => 'aktif']);

    ClassLearner::factory()->create([
        'learner_id' => $learnerFromClassA->id,
        'class_id' => $previousClassA->id,
        'academic_year_id' => $previousYear->id,
    ]);
    ClassLearner::factory()->create([
        'learner_id' => $learnerFromClassB->id,
        'class_id' => $previousClassB->id,
        'academic_year_id' => $previousYear->id,
    ]);

    $page = Livewire::test(ManageClassLearners::class, ['record' => $targetClass->id])
        ->assertSuccessful()
        ->assertSet('academic_year_id', $activeYear->id)
        ->assertSee('Belum Pernah Punya Kelas')
        ->set('filterPreviousClass', (string) $previousClassA->id);

    expect($page->instance()->unregisteredLearners->pluck('id')->all())
        ->toBe([$learnerFromClassA->id])
        ->and($page->instance()->previousClassOptions)
        ->toHaveKey((string) $previousClassA->id, 'Kelas Lama A')
        ->and($page->instance()->previousClassOptions)
        ->toHaveKey((string) $previousClassB->id, 'Kelas Lama B');

    $page->call('moveAllFiltered');

    expect(ClassLearner::where('learner_id', $learnerFromClassA->id)
        ->where('class_id', $targetClass->id)
        ->where('academic_year_id', $activeYear->id)
        ->exists())->toBeTrue()
        ->and(ClassLearner::where('learner_id', $learnerFromClassB->id)
            ->where('academic_year_id', $activeYear->id)
            ->exists())->toBeFalse()
        ->and(ClassLearner::where('learner_id', $learnerWithoutPreviousClass->id)
            ->where('academic_year_id', $activeYear->id)
            ->exists())->toBeFalse();
});

it('merender tabel AuditLogResource dengan skema kolom terbaru', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $admin->givePermissionTo(Permission::findOrCreate('audit-log.view'));
    $this->actingAs($admin);

    AuditLog::create([
        'user_id' => $admin->id,
        'action' => 'login',
        'model_type' => User::class,
        'model_id' => $admin->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'PestTest',
    ]);

    Livewire::test(AuditLogResource::getPages()['index']->getPage())
        ->assertSuccessful()
        ->assertCanSeeTableRecords(AuditLog::all())
        ->searchTable($admin->name)
        ->assertCanSeeTableRecords(AuditLog::all());
});

it('menjaga atomisitas mutasi User dan Tutor serta tidak memakai password123 default', function () {
    $result = app(ImportService::class)->importTutors([[
        'name' => 'Tutor Tanpa Password',
        'email' => 'randompass@example.com',
        'nip' => 'NIP-001',
    ]]);

    $user = User::where('email', 'randompass@example.com')->firstOrFail();

    expect($result->imported)->toBe(1)
        ->and(Hash::check('password123', $user->password))->toBeFalse();

    Tutor::creating(function () {
        throw new RuntimeException('Simulated Tutor failure');
    });

    try {
        app(ImportService::class)->importTutors([[
            'name' => 'Tutor Rollback',
            'email' => 'rollback@example.com',
        ]]);
    } catch (RuntimeException) {
        // Expected rollback trigger
    }

    expect(User::where('email', 'rollback@example.com')->exists())->toBeFalse();
});
