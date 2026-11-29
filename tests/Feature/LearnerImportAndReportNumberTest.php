<?php

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\ImportHistory;
use App\Models\Learner;
use App\Models\Program;
use App\Models\SchoolProfile;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Services\ImportService;
use App\Services\ReportCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin');
});

it('melewati siswa yang sudah ada secara default saat import', function () {
    $program = Program::factory()->create();
    $learner = Learner::factory()->create([
        'nis' => '900001',
        'nisn' => '900001',
        'name' => 'Nama Lama',
        'report_number' => 'RPT-00001',
    ]);

    $result = app(ImportService::class)->importLearners([[
        'program_id' => $program->id,
        'nis' => '900001',
        'nisn' => '900001',
        'name' => 'Nama Baru',
        'report_number' => 'RPT-00099',
    ]]);

    expect($result->imported)->toBe(0)
        ->and($result->updated)->toBe(0)
        ->and($result->skipped)->toBe(1)
        ->and($learner->fresh()->name)->toBe('Nama Lama')
        ->and($learner->fresh()->report_number)->toBe('RPT-00001');
});

it('menimpa siswa yang sudah ada saat mode update dipilih', function () {
    $program = Program::factory()->create();
    $learner = Learner::factory()->create([
        'nis' => '900002',
        'nisn' => '900002',
        'name' => 'Nama Lama',
        'report_number' => 'RPT-00002',
    ]);

    $result = app(ImportService::class)->importLearners([[
        'program_id' => $program->id,
        'nis' => '900002',
        'nisn' => '900002',
        'name' => 'Nama Baru',
        'report_number' => 'RPT-00098',
    ]], ImportService::MODE_UPDATE);

    expect($result->imported)->toBe(0)
        ->and($result->updated)->toBe(1)
        ->and($result->skipped)->toBe(0)
        ->and($learner->fresh()->name)->toBe('Nama Baru')
        ->and($learner->fresh()->report_number)->toBe('RPT-00098');
});

it('memakai report_number siswa sebagai nomor rapor, bukan urutan rombel', function () {
    SchoolProfile::factory()->create();
    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $semester = Semester::factory()->create(['academic_year_id' => $year->id]);
    $class = Classes::factory()->create();

    $first = Learner::factory()->create(['name' => 'Aaa', 'report_number' => 'RPT-00001']);
    $learner = Learner::factory()->create(['name' => 'Budi', 'report_number' => 'RPT-00042']);

    foreach ([$first, $learner] as $member) {
        ClassLearner::create([
            'learner_id' => $member->id,
            'class_id' => $class->id,
            'academic_year_id' => $year->id,
        ]);
    }

    $service = app(ReportCardService::class);

    $loadData = new ReflectionMethod($service, 'loadData');
    $data = $loadData->invoke($service, $learner->id, $year->id, $semester->id);

    $renderHtml = new ReflectionMethod($service, 'renderHtml');
    $html = $renderHtml->invoke($service, $data, ['cover']);

    expect($data['reportNumber'])->toBe('RPT-00042')
        ->and($html)->toContain('RPT-00042');
});

it('mencocokkan siswa lebih dulu berdasarkan NISN', function () {
    $program = Program::factory()->create();
    $learner = Learner::factory()->create([
        'nis' => '700001',
        'nisn' => '700002',
        'name' => 'Nama Lama',
        'report_number' => 'RPT-00001',
    ]);

    $result = app(ImportService::class)->importLearners([[
        'program_id' => $program->id,
        'nis' => '',
        'nisn' => '700002',
        'name' => 'Nama Baru',
        'report_number' => 'RPT-00077',
    ]], ImportService::MODE_UPDATE);

    expect($result->updated)->toBe(1)
        ->and($learner->fresh()->name)->toBe('Nama Baru')
        ->and($learner->fresh()->report_number)->toBe('RPT-00077')
        ->and($learner->fresh()->nis)->toBe('700001');
});

it('memperbarui siswa tanpa NIS dan NISN lewat nama, tanggal lahir, dan nama ibu', function () {
    $program = Program::factory()->create();
    $learner = Learner::factory()->create([
        'nis' => null,
        'nisn' => null,
        'name' => 'Siti Aminah',
        'birth_date' => '2010-02-03',
        'mother_name' => 'Sri Sari',
        'report_number' => 'RPT-00002',
    ]);

    $result = app(ImportService::class)->importLearners([[
        'program_id' => $program->id,
        'nis' => '',
        'nisn' => '',
        'name' => '  siti   AMINAH  ',
        'birth_date' => '2010-02-03',
        'mother_name' => '  SRI sari ',
        'report_number' => 'RPT-00078',
    ]], ImportService::MODE_UPDATE);

    expect($result->updated)->toBe(1)
        ->and($learner->fresh()->report_number)->toBe('RPT-00078')
        ->and($learner->fresh()->nis)->toBeNull()
        ->and($learner->fresh()->nisn)->toBeNull();
});

it('menolak identitas yang bertentangan tanpa menimpa data', function () {
    $program = Program::factory()->create();
    $first = Learner::factory()->create([
        'nis' => '701001',
        'nisn' => '702001',
        'name' => 'Siswa Pertama',
    ]);
    $second = Learner::factory()->create([
        'nis' => '701002',
        'nisn' => '702002',
        'name' => 'Siswa Kedua',
    ]);

    $result = app(ImportService::class)->importLearners([[
        'program_id' => $program->id,
        'nis' => '701002',
        'nisn' => '702001',
        'name' => 'Siswa Baru',
    ]], ImportService::MODE_UPDATE);

    expect($result->skipped)->toBe(1)
        ->and($result->updated)->toBe(0)
        ->and(json_encode($result->errors))->toContain('Identitas bertentangan')
        ->and($first->fresh()->name)->toBe('Siswa Pertama')
        ->and($second->fresh()->name)->toBe('Siswa Kedua');
});

it('menambah siswa baru tanpa NIS dan NISN dengan identitas lengkap', function () {
    $program = Program::factory()->create();

    $result = app(ImportService::class)->importLearners([[
        'program_id' => $program->id,
        'nis' => '',
        'nisn' => '',
        'name' => 'Siswa Tanpa NIS',
        'gender' => 'L',
        'birth_place' => 'Kota Test',
        'birth_date' => '2011-05-06',
        'address' => 'Alamat Test',
        'status' => 'aktif',
        'religion' => 'Islam',
        'child_order' => 1,
        'phone' => '081234567890',
        'admission_date' => '2020-01-01',
        'admission_class' => '1',
        'admission_status' => 'baru',
        'mother_name' => 'Ibu Tanpa NIS',
        'report_number' => 'RPT-00079',
    ]]);

    expect($result->imported)->toBe(1);

    $learner = Learner::where('name', 'Siswa Tanpa NIS')->firstOrFail();

    expect($learner->nis)->toBeNull()
        ->and($learner->nisn)->toBeNull()
        ->and($learner->report_number)->toBe('RPT-00079');
});

it('mengimpor nilai berdasarkan NISN', function () {
    $academicYear = AcademicYear::factory()->create(['is_active' => true]);
    $semester = Semester::factory()->create(['academic_year_id' => $academicYear->id]);
    $subject = Subject::factory()->create();
    $learner = Learner::factory()->create([
        'nis' => null,
        'nisn' => '703001',
    ]);

    $result = app(ImportService::class)->importGrades([[
        'nis' => '',
        'nisn' => '703001',
        'name' => $learner->name,
        'subject_id' => $subject->id,
        'academic_year_id' => $academicYear->id,
        'semester_id' => $semester->id,
        'task_score' => 80,
        'pts_score' => 80,
        'pas_score' => 80,
        'practice_score' => 80,
    ]]);

    expect($result->imported)->toBe(1)
        ->and($result->skipped)->toBe(0);

    $this->assertDatabaseHas('grades', [
        'learner_id' => $learner->id,
        'subject_id' => $subject->id,
        'final_score' => 80,
    ]);
});

it('tetap menerima learner_id pada impor transaksi', function () {
    $academicYear = AcademicYear::factory()->create(['is_active' => true]);
    $semester = Semester::factory()->create(['academic_year_id' => $academicYear->id]);
    $subject = Subject::factory()->create();
    $learner = Learner::factory()->create(['nis' => null, 'nisn' => null]);

    $result = app(ImportService::class)->importGrades([[
        'learner_id' => $learner->id,
        'subject_id' => $subject->id,
        'academic_year_id' => $academicYear->id,
        'semester_id' => $semester->id,
        'task_score' => 90,
        'pts_score' => 90,
        'pas_score' => 90,
        'practice_score' => 90,
    ]]);

    expect($result->imported)->toBe(1)
        ->and($result->skipped)->toBe(0);

    $this->assertDatabaseHas('grades', [
        'learner_id' => $learner->id,
        'final_score' => 90,
    ]);
});

it('menyediakan unduhan error XLSX dari riwayat import', function () {
    $user = User::factory()->create();
    $role = Role::findOrCreate('admin');
    $role->givePermissionTo(Permission::findOrCreate('import.learner'));
    $user->assignRole($role);

    $history = ImportHistory::create([
        'type' => 'learner',
        'file_name' => 'siswa.xlsx',
        'total_rows' => 1,
        'imported' => 0,
        'updated' => 0,
        'skipped' => 1,
        'errors' => [[
            'row' => 2,
            'errors' => ['identity' => ['Identitas tidak valid.']],
            'context' => [
                'method' => 'NISN',
                'nisn' => '123',
                'nis' => null,
                'name' => 'Siswa',
                'birth_date' => null,
                'mother_name' => null,
            ],
        ]],
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('import.errors', $history))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

it('menolak unduhan error import tanpa permission', function () {
    $user = User::factory()->create();

    $history = ImportHistory::create([
        'type' => 'learner',
        'file_name' => 'siswa.xlsx',
        'total_rows' => 1,
        'errors' => [],
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->get(route('import.errors', $history))
        ->assertForbidden();
});
