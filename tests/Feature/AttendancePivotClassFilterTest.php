<?php

use App\Filament\Resources\Attendances\Pages\ManageAttendancePivot;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\HomeroomTeacher;
use App\Models\Learner;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use ReflectionMethod;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('tutor');
    Permission::findOrCreate('attendance.view');
});

it('menampilkan filter kelas pada rekap presensi ketika tutor mengampu lebih dari satu kelas', function () {
    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    $tutor->givePermissionTo('attendance.view');
    $this->actingAs($tutor);

    $classA = Classes::factory()->create(['name' => 'Kelas 10 A']);
    $classB = Classes::factory()->create(['name' => 'Kelas 10 B']);
    $otherClass = Classes::factory()->create(['name' => 'Kelas 10 C']);

    HomeroomTeacher::factory()->create(['user_id' => $tutor->id, 'class_id' => $classA->id]);
    HomeroomTeacher::factory()->create(['user_id' => $tutor->id, 'class_id' => $classB->id]);

    $test = Livewire::test(ManageAttendancePivot::class);
    $options = $test->instance()->getSchema('filterForm')->getComponent('class_id')->getOptions();

    expect($options)->toHaveKey($classA->id)
        ->and($options)->toHaveKey($classB->id)
        ->and($options)->not->toHaveKey($otherClass->id);
});

it('tidak menampilkan filter kelas ketika tutor hanya mengampu satu kelas', function () {
    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    $tutor->givePermissionTo('attendance.view');
    $this->actingAs($tutor);

    $class = Classes::factory()->create(['name' => 'Kelas 10 A']);
    HomeroomTeacher::factory()->create(['user_id' => $tutor->id, 'class_id' => $class->id]);

    $test = Livewire::test(ManageAttendancePivot::class);

    expect($test->instance()->class_id)->toBe($class->id)
        ->and($test->instance()->getSchema('filterForm')->getComponent('class_id'))->toBeNull();
});

it('membatasi rekap presensi pada kelas yang dipilih', function () {
    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    $tutor->givePermissionTo('attendance.view');
    $this->actingAs($tutor);

    $classA = Classes::factory()->create(['name' => 'Kelas 10 A']);
    $classB = Classes::factory()->create(['name' => 'Kelas 10 B']);
    HomeroomTeacher::factory()->create(['user_id' => $tutor->id, 'class_id' => $classA->id]);
    HomeroomTeacher::factory()->create(['user_id' => $tutor->id, 'class_id' => $classB->id]);

    $year = AcademicYear::factory()->create();
    $semester = Semester::factory()->create(['academic_year_id' => $year->id]);

    $learnerA = Learner::factory()->create(['name' => 'Siswa Kelas A']);
    $learnerB = Learner::factory()->create(['name' => 'Siswa Kelas B']);
    ClassLearner::factory()->create(['learner_id' => $learnerA->id, 'class_id' => $classA->id, 'academic_year_id' => $year->id]);
    ClassLearner::factory()->create(['learner_id' => $learnerB->id, 'class_id' => $classB->id, 'academic_year_id' => $year->id]);

    Attendance::factory()->create([
        'learner_id' => $learnerA->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
    ]);
    Attendance::factory()->create([
        'learner_id' => $learnerB->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
    ]);

    $component = new ManageAttendancePivot;
    $component->class_id = $classA->id;

    $query = (new ReflectionMethod(ManageAttendancePivot::class, 'getTableQuery'))->invoke($component);

    expect($query->pluck('learner_name')->all())->toBe(['Siswa Kelas A']);
});
