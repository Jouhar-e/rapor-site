<?php

use App\Filament\Pages\ImportGrade;
use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Grade;
use App\Models\HomeroomTeacher;
use App\Models\Learner;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Services\ImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Role::findOrCreate('admin');
    Role::findOrCreate('tutor');
    Permission::findOrCreate('import.grade');
});

it('memfilter opsi subject_id berdasarkan class_id yang dipilih dan menghubungkan tombol unduh template', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $admin->givePermissionTo('import.grade');
    $this->actingAs($admin);

    $classA = Classes::factory()->create(['name' => 'Paket C X-A', 'status' => 'aktif']);
    $classB = Classes::factory()->create(['name' => 'Paket C X-B', 'status' => 'aktif']);

    $subjectA = Subject::factory()->create(['class_id' => $classA->id, 'name' => 'Matematika X-A']);
    $subjectB = Subject::factory()->create(['class_id' => $classB->id, 'name' => 'Biologi X-B']);

    $component = Livewire::test(ImportGrade::class)
        ->assertSuccessful()
        ->set('data.class_id', $classA->id)
        ->set('data.subject_id', $subjectA->id);

    $form = $component->instance()->form;
    $subjectField = collect($form->getFlatComponents())->first(fn ($c) => method_exists($c, 'getName') && $c->getName() === 'subject_id');

    expect($subjectField)->not->toBeNull()
        ->and($subjectField->getOptions())->toHaveKey($subjectA->id)
        ->and($subjectField->getOptions())->not->toHaveKey($subjectB->id);

    // Ganti kelas harus mereset subject_id menjadi null dan memperbarui opsi + URL template
    $component->set('data.class_id', $classB->id)
        ->assertSet('data.subject_id', null)
        ->assertActionExists('downloadTemplate');

    $updatedForm = $component->instance()->form;
    $updatedSubjectField = collect($updatedForm->getFlatComponents())->first(fn ($c) => method_exists($c, 'getName') && $c->getName() === 'subject_id');

    expect($updatedSubjectField->getOptions())->toHaveKey($subjectB->id)
        ->and($updatedSubjectField->getOptions())->not->toHaveKey($subjectA->id)
        ->and($component->instance()->getCachedHeaderActions()[0]->getUrl())->toBe(route('grade.template', ['class' => $classB->id]));
});

it('menetapkan class_id default untuk wali kelas tunggal dan membatasi opsi kelas untuk tutor', function () {
    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $classA = Classes::factory()->create(['name' => 'Kelas Binaan A', 'status' => 'aktif']);
    $classB = Classes::factory()->create(['name' => 'Kelas Lain B', 'status' => 'aktif']);

    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    $tutor->givePermissionTo('import.grade');
    HomeroomTeacher::factory()->create([
        'user_id' => $tutor->id,
        'class_id' => $classA->id,
        'academic_year_id' => $year->id,
    ]);

    $this->actingAs($tutor);

    $component = Livewire::test(ImportGrade::class)
        ->assertSuccessful()
        ->assertSet('data.class_id', $classA->id);

    $classField = collect($component->instance()->form->getFlatComponents())
        ->first(fn ($c) => method_exists($c, 'getName') && $c->getName() === 'class_id');

    expect($classField->getOptions())->toHaveKey($classA->id)
        ->and($classField->getOptions())->not->toHaveKey($classB->id);
});

it('menolak baris siswa yang bukan anggota class_id terpilih saat import nilai', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $admin->givePermissionTo('import.grade');
    $this->actingAs($admin);

    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $semester = Semester::factory()->create(['academic_year_id' => $year->id, 'is_active' => true]);

    $classA = Classes::factory()->create(['name' => 'Kelas A', 'status' => 'aktif']);
    $classB = Classes::factory()->create(['name' => 'Kelas B', 'status' => 'aktif']);

    $subjectA = Subject::factory()->create(['class_id' => $classA->id, 'name' => 'Bahasa Indonesia A']);

    $learnerA = Learner::factory()->create(['nis' => '10001', 'nisn' => '90001', 'name' => 'Siswa Kelas A']);
    $learnerB = Learner::factory()->create(['nis' => '10002', 'nisn' => '90002', 'name' => 'Siswa Kelas B']);

    ClassLearner::factory()->create(['learner_id' => $learnerA->id, 'class_id' => $classA->id, 'academic_year_id' => $year->id]);
    ClassLearner::factory()->create(['learner_id' => $learnerB->id, 'class_id' => $classB->id, 'academic_year_id' => $year->id]);

    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([
        ['nis', 'nisn', 'name', 'birth_date', 'mother_name', 'task_score', 'pts_score', 'pas_score', 'practice_score', 'competency_description'],
        ['10001', '90001', 'Siswa Kelas A', '', '', 85, 85, 85, 85, 'Baik'],
        ['10002', '90002', 'Siswa Kelas B', '', '', 90, 90, 90, 90, 'Salah Kelas'],
    ]);

    $tempPath = tempnam(sys_get_temp_dir(), 'import_grade_test_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tempPath);

    try {
        $uploadedFile = UploadedFile::fake()->createWithContent(
            'nilai-uji.xlsx',
            (string) file_get_contents($tempPath),
        );

        $component = Livewire::test(ImportGrade::class)
            ->set('data.academic_year_id', $year->id)
            ->set('data.semester_id', $semester->id)
            ->set('data.class_id', $classA->id)
            ->set('data.subject_id', $subjectA->id)
            ->set('data.file', $uploadedFile)
            ->call('preview')
            ->assertSet('step', 2)
            ->call('executeImport')
            ->assertSet('step', 3);

        $result = $component->get('importResult');

        expect($result['imported'])->toBe(1)
            ->and($result['skipped'])->toBe(1)
            ->and($result['errors'])->toHaveCount(1)
            ->and($result['errors'][0]['errors'])->toHaveKey('class_id');

        expect(Grade::where('learner_id', $learnerA->id)->exists())->toBeTrue()
            ->and(Grade::where('learner_id', $learnerB->id)->exists())->toBeFalse();
    } finally {
        @unlink($tempPath);
    }

    // Uji langsung ImportService dengan parameter $classId
    $directResult = app(ImportService::class)->importGrades([[
        'learner_id' => $learnerB->id,
        'subject_id' => $subjectA->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
        'task_score' => 75,
    ]], $classA->id);

    expect($directResult->imported)->toBe(0)
        ->and($directResult->skipped)->toBe(1)
        ->and($directResult->errors[0]['errors'])->toHaveKey('class_id');
});
