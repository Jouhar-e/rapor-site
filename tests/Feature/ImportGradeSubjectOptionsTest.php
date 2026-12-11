<?php

use App\Filament\Pages\ImportGrade;
use App\Filament\Resources\Grades\GradeResource;
use App\Models\Classes;
use App\Models\HomeroomTeacher;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin');
    Role::findOrCreate('tutor');
    Permission::findOrCreate('import.grade');
});

it('tidak menampilkan mapel tanpa kelas pada pilihan import nilai', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $class = Classes::factory()->create(['name' => 'Kelas 10 A']);
    $linked = Subject::factory()->create(['class_id' => $class->id, 'name' => 'Matematika']);
    $unlinked = Subject::factory()->create(['class_id' => null, 'name' => 'Mapel Tanpa Kelas']);

    $options = GradeResource::getSubjectOptions();

    expect($options)->toHaveKey($linked->id)
        ->and($options)->not->toHaveKey($unlinked->id);
});

it('form import nilai memakai daftar mapel yang sudah terhubung dengan kelas', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $admin->givePermissionTo('import.grade');
    $this->actingAs($admin);

    $class = Classes::factory()->create(['name' => 'Kelas 10 A']);
    $linked = Subject::factory()->create(['class_id' => $class->id]);
    $unlinked = Subject::factory()->create(['class_id' => null]);

    $test = Livewire::test(ImportGrade::class);
    $emptyOptions = $test->instance()->form->getFlatComponents()['subject_id']->getOptions();

    expect($emptyOptions)->toBe([]);

    $test->set('data.class_id', $class->id);
    $selectOptions = $test->instance()->form->getFlatComponents()['subject_id']->getOptions();

    expect($selectOptions)->toHaveKey($linked->id)
        ->and($selectOptions)->not->toHaveKey($unlinked->id);
});

it('membatasi mapel import tutor pada kelas yang diampu', function () {
    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    $tutor->givePermissionTo('import.grade');
    $this->actingAs($tutor);

    $classA = Classes::factory()->create(['name' => 'Kelas 10 A']);
    $classC = Classes::factory()->create(['name' => 'Kelas 10 C']);
    HomeroomTeacher::factory()->create(['user_id' => $tutor->id, 'class_id' => $classA->id]);

    $subjectA = Subject::factory()->create(['class_id' => $classA->id]);
    $subjectC = Subject::factory()->create(['class_id' => $classC->id]);

    $test = Livewire::test(ImportGrade::class);
    $selectOptions = $test->instance()->form->getFlatComponents()['subject_id']->getOptions();

    expect($selectOptions)->toHaveKey($subjectA->id)
        ->and($selectOptions)->not->toHaveKey($subjectC->id);
});
