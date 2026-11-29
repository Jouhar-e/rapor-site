<?php

use App\Filament\Resources\Grades\GradeResource;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\HomeroomTeacher;
use App\Models\Learner;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin');
    Role::findOrCreate('tutor');
});

it('hanya menampilkan mapel kelas peserta didik yang dipilih untuk admin', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $classA = Classes::factory()->create(['name' => 'Kelas 10 A']);
    $classC = Classes::factory()->create(['name' => 'Kelas 10 C']);

    $learner = Learner::factory()->create();
    ClassLearner::factory()->create(['learner_id' => $learner->id, 'class_id' => $classA->id]);

    $subjectA = Subject::factory()->create(['class_id' => $classA->id, 'name' => 'Matematika']);
    $subjectC = Subject::factory()->create(['class_id' => $classC->id, 'name' => 'IPA']);

    $options = GradeResource::getSubjectOptions($learner->id);

    expect($options)->toHaveKey($subjectA->id)
        ->and($options)->not->toHaveKey($subjectC->id);
});

it('mengikuti kelas yang dipilih pada filter halaman', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $classA = Classes::factory()->create(['name' => 'Kelas 10 A']);
    $classC = Classes::factory()->create(['name' => 'Kelas 10 C']);
    $learnerA = Learner::factory()->create();
    $learnerC = Learner::factory()->create();
    ClassLearner::factory()->create(['learner_id' => $learnerA->id, 'class_id' => $classA->id]);
    ClassLearner::factory()->create(['learner_id' => $learnerC->id, 'class_id' => $classC->id]);

    $subjectA = Subject::factory()->create(['class_id' => $classA->id]);
    $subjectC = Subject::factory()->create(['class_id' => $classC->id]);

    $livewire = new class($classC->id)
    {
        public function __construct(public ?int $class_id) {}
    };

    expect(GradeResource::getSubjectOptions(null, $livewire))->toHaveKey($subjectC->id)
        ->and(GradeResource::getSubjectOptions(null, $livewire))->not->toHaveKey($subjectA->id)
        ->and(GradeResource::getLearnerOptions($livewire))->toHaveKey($learnerC->id)
        ->and(GradeResource::getLearnerOptions($livewire))->not->toHaveKey($learnerA->id);
});

it('membatasi mapel tutor pada kelas yang diampunya', function () {
    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    $this->actingAs($tutor);

    $classA = Classes::factory()->create(['name' => 'Kelas 10 A']);
    $classC = Classes::factory()->create(['name' => 'Kelas 10 C']);
    HomeroomTeacher::factory()->create(['user_id' => $tutor->id, 'class_id' => $classA->id]);

    $subjectA = Subject::factory()->create(['class_id' => $classA->id]);
    $subjectC = Subject::factory()->create(['class_id' => $classC->id]);

    $learnerA = Learner::factory()->create();
    $learnerC = Learner::factory()->create();
    ClassLearner::factory()->create(['learner_id' => $learnerA->id, 'class_id' => $classA->id]);
    ClassLearner::factory()->create(['learner_id' => $learnerC->id, 'class_id' => $classC->id]);

    expect(GradeResource::getSubjectOptions($learnerA->id))->toHaveKey($subjectA->id)
        ->and(GradeResource::getSubjectOptions($learnerA->id))->not->toHaveKey($subjectC->id)
        ->and(GradeResource::getLearnerOptions())->toHaveKey($learnerA->id)
        ->and(GradeResource::getLearnerOptions())->not->toHaveKey($learnerC->id);
});

it('tidak menampilkan mapel kelas lain kepada tutor meski peserta didik dipaksa', function () {
    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    $this->actingAs($tutor);

    $classA = Classes::factory()->create(['name' => 'Kelas 10 A']);
    $classC = Classes::factory()->create(['name' => 'Kelas 10 C']);
    HomeroomTeacher::factory()->create(['user_id' => $tutor->id, 'class_id' => $classA->id]);

    $learnerC = Learner::factory()->create();
    ClassLearner::factory()->create(['learner_id' => $learnerC->id, 'class_id' => $classC->id]);

    expect(GradeResource::getSubjectOptions($learnerC->id))->toBe([]);
});
