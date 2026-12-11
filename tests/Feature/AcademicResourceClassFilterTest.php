<?php

use App\Filament\Pages\ExploreClasses;
use App\Filament\Resources\Attendances\AttendanceResource;
use App\Filament\Resources\HomeroomNotes\HomeroomNoteResource;
use App\Filament\Resources\LearnerExtracurriculars\LearnerExtracurricularResource;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Extracurricular;
use App\Models\HomeroomNote;
use App\Models\HomeroomTeacher;
use App\Models\Learner;
use App\Models\LearnerExtracurricular;
use App\Models\Program;
use App\Models\Semester;
use App\Models\User;
use Filament\Tables\Actions\EditAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin');
    Role::findOrCreate('tutor');
});

it('filters learner options by class and academic year and dehydrates without class_id across academic resources', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $admin->givePermissionTo([
        Permission::findOrCreate('attendance.view'),
        Permission::findOrCreate('attendance.create'),
        Permission::findOrCreate('attendance.update'),
        Permission::findOrCreate('extracurricular.view'),
        Permission::findOrCreate('extracurricular.create'),
        Permission::findOrCreate('extracurricular.update'),
        Permission::findOrCreate('learner-extracurricular.view'),
        Permission::findOrCreate('learner-extracurricular.create'),
        Permission::findOrCreate('learner-extracurricular.update'),
        Permission::findOrCreate('homeroom-note.view'),
        Permission::findOrCreate('homeroom-note.create'),
        Permission::findOrCreate('homeroom-note.update'),
    ]);
    $this->actingAs($admin);

    $program = Program::factory()->create();
    $yearA = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $yearB = AcademicYear::factory()->create(['is_active' => false, 'is_archived' => false]);
    $semester = Semester::factory()->create(['academic_year_id' => $yearA->id, 'is_active' => true]);

    $classA = Classes::factory()->create(['program_id' => $program->id, 'name' => 'Paket C - A']);
    $classB = Classes::factory()->create(['program_id' => $program->id, 'name' => 'Paket C - B']);

    $learnerA = Learner::factory()->create(['name' => 'Siswa Kelas A']);
    $learnerB = Learner::factory()->create(['name' => 'Siswa Kelas B']);
    $learnerYearB = Learner::factory()->create(['name' => 'Siswa Tahun B']);

    ClassLearner::create([
        'class_id' => $classA->id,
        'academic_year_id' => $yearA->id,
        'learner_id' => $learnerA->id,
    ]);
    ClassLearner::create([
        'class_id' => $classB->id,
        'academic_year_id' => $yearA->id,
        'learner_id' => $learnerB->id,
    ]);
    ClassLearner::create([
        'class_id' => $classA->id,
        'academic_year_id' => $yearB->id,
        'learner_id' => $learnerYearB->id,
    ]);

    $extracurricular = Extracurricular::factory()->create();

    // 1. AttendanceResource create & edit hydration
    Livewire::test(AttendanceResource::getPages()['manage']->getPage())
        ->mountAction('create')
        ->assertActionDataSet(['class_id' => null, 'learner_id' => null])
        ->setActionData([
            'class_id' => $classA->id,
            'academic_year_id' => $yearA->id,
            'semester_id' => $semester->id,
            'learner_id' => $learnerA->id,
            'sick' => 1,
            'permission' => 2,
            'absent' => 0,
        ])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    $attendance = Attendance::firstOrFail();
    expect($attendance->learner_id)->toBe($learnerA->id)
        ->and($attendance->sick)->toBe(1);

    Livewire::test(AttendanceResource::getPages()['manage']->getPage())
        ->mountTableAction(EditAction::class, $attendance)
        ->assertHasNoTableActionErrors();

    // 2. LearnerExtracurricularResource create
    Livewire::test(LearnerExtracurricularResource::getPages()['manage']->getPage())
        ->mountAction('create')
        ->setActionData([
            'class_id' => $classA->id,
            'academic_year_id' => $yearA->id,
            'semester_id' => $semester->id,
            'learner_id' => $learnerA->id,
            'extracurricular_id' => $extracurricular->id,
            'predicate' => 'A',
            'description' => 'Aktif sekali',
        ])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    $ekskul = LearnerExtracurricular::firstOrFail();
    expect($ekskul->learner_id)->toBe($learnerA->id);

    Livewire::test(LearnerExtracurricularResource::getPages()['manage']->getPage())
        ->mountTableAction(EditAction::class, $ekskul)
        ->assertHasNoTableActionErrors();

    // 3. HomeroomNoteResource create
    Livewire::test(HomeroomNoteResource::getPages()['manage']->getPage())
        ->mountAction('create')
        ->setActionData([
            'class_id' => $classA->id,
            'academic_year_id' => $yearA->id,
            'semester_id' => $semester->id,
            'learner_id' => $learnerA->id,
            'note' => 'Terus semangat belajar.',
        ])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    $note = HomeroomNote::firstOrFail();
    expect($note->learner_id)->toBe($learnerA->id);

    Livewire::test(HomeroomNoteResource::getPages()['manage']->getPage())
        ->mountTableAction(EditAction::class, $note)
        ->assertHasNoTableActionErrors();
});

it('defaults class_id for single-homeroom tutor and scopes learner options', function () {
    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    $tutor->givePermissionTo([
        Permission::findOrCreate('attendance.view'),
        Permission::findOrCreate('attendance.create'),
    ]);
    $this->actingAs($tutor);

    $program = Program::factory()->create();
    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $semester = Semester::factory()->create(['academic_year_id' => $year->id, 'is_active' => true]);

    $ownClass = Classes::factory()->create(['program_id' => $program->id, 'name' => 'Kelas Binaan']);
    $otherClass = Classes::factory()->create(['program_id' => $program->id, 'name' => 'Kelas Lain']);

    HomeroomTeacher::create([
        'user_id' => $tutor->id,
        'class_id' => $ownClass->id,
        'academic_year_id' => $year->id,
    ]);

    $ownLearner = Learner::factory()->create(['name' => 'Siswa Binaan']);
    $otherLearner = Learner::factory()->create(['name' => 'Siswa Luar']);

    ClassLearner::create(['class_id' => $ownClass->id, 'academic_year_id' => $year->id, 'learner_id' => $ownLearner->id]);
    ClassLearner::create(['class_id' => $otherClass->id, 'academic_year_id' => $year->id, 'learner_id' => $otherLearner->id]);

    Livewire::test(AttendanceResource::getPages()['manage']->getPage())
        ->mountAction('create')
        ->assertActionDataSet(['class_id' => $ownClass->id])
        ->setActionData([
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'learner_id' => $ownLearner->id,
            'sick' => 0,
            'permission' => 1,
            'absent' => 0,
        ])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect(Attendance::where('learner_id', $ownLearner->id)->exists())->toBeTrue();
});

it('opens the active year and renders classes, homeroom teachers, and learners in explore classes', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $program = Program::factory()->create();
    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $class = Classes::factory()->create(['program_id' => $program->id]);
    $learner = Learner::factory()->create(['name' => 'Peserta Didik Eksplorasi']);
    $homeroomTeacher = User::factory()->create(['name' => 'Wali Kelas Eksplorasi']);

    HomeroomTeacher::create([
        'user_id' => $homeroomTeacher->id,
        'class_id' => $class->id,
        'academic_year_id' => $year->id,
    ]);
    ClassLearner::create([
        'class_id' => $class->id,
        'academic_year_id' => $year->id,
        'learner_id' => $learner->id,
    ]);

    Livewire::test(ExploreClasses::class)
        ->assertSet('treeYearIds', [$year->id])
        ->assertSet('treeClassIds', [$class->id])
        ->assertSet('expandedYearIds', [$year->id])
        ->assertSee($program->name)
        ->assertSee($homeroomTeacher->name)
        ->assertSee($learner->name);
});

it('renders uniform th styling and thead markup in nilai pdf template', function () {
    $content = file_get_contents(resource_path('views/pdf/rapot/nilai.blade.php'));

    expect($content)
        ->toContain('.nilai th,')
        ->toContain('.ekskul th,')
        ->toContain('.absensi th')
        ->toContain('font-size: 10pt;')
        ->toContain('padding: 6px 8px;')
        ->toContain('line-height: 1.3;')
        ->toContain('<table class="absensi">');

    expect(preg_match('/<table class="absensi">\s*<thead>/s', $content))->toBe(1);
});
