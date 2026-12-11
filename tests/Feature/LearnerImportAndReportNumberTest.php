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
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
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

it('memperbarui nis dan nisn siswa lama lewat nama dan tanggal lahir', function (mixed $birthDate) {
    $program = Program::factory()->create();
    $learner = Learner::factory()->create([
        'program_id' => $program->id,
        'nis' => null,
        'nisn' => null,
        'name' => 'Siti  Aminah',
        'birth_date' => '2010-02-03',
        'mother_name' => null,
        'address' => 'Alamat Lama',
        'phone' => '081111111111',
        'report_number' => 'RPT-00010',
    ]);

    $result = app(ImportService::class)->importLearners([[
        'program_id' => $program->id,
        'nis' => '800001',
        'nisn' => '900001',
        'name' => '  SITI aminah ',
        'birth_date' => $birthDate,
        'mother_name' => '-',
        'address' => '',
        'phone' => '-',
        'report_number' => 'RPT-00011',
    ]], ImportService::MODE_UPDATE);

    $learner->refresh();

    expect($result->updated)->toBe(1)
        ->and($result->imported)->toBe(0)
        ->and($result->errors)->toBe([])
        ->and($learner->nis)->toBe('800001')
        ->and($learner->nisn)->toBe('900001')
        ->and($learner->birth_date->toDateString())->toBe('2010-02-03')
        ->and($learner->mother_name)->toBeNull()
        ->and($learner->address)->toBe('Alamat Lama')
        ->and($learner->phone)->toBe('081111111111')
        ->and($learner->report_number)->toBe('RPT-00011');
})->with([
    'tanggal indonesia' => '03/02/2010',
    'serial excel' => ExcelDate::PHPToExcel(new DateTimeImmutable('2010-02-03')),
]);

it('menganggap strip pada nis dan nisn sebagai kosong', function () {
    $program = Program::factory()->create();
    $existing = Learner::factory()->create([
        'program_id' => $program->id,
        'nis' => '810001',
        'nisn' => '910001',
        'name' => 'Andi Wijaya',
        'birth_date' => '2008-07-08',
        'report_number' => 'RPT-00020',
    ]);

    $result = app(ImportService::class)->importLearners([
        [
            'program_id' => $program->id,
            'nis' => '-',
            'nisn' => '-',
            'name' => 'andi wijaya',
            'birth_date' => '08/07/2008',
            'report_number' => 'RPT-00021',
        ],
        [
            'program_id' => $program->id,
            'nis' => '-',
            'nisn' => '-',
            'name' => 'Siswa Baru Satu',
            'gender' => 'L',
            'birth_date' => '01/01/2012',
        ],
        [
            'program_id' => $program->id,
            'nis' => '-',
            'nisn' => '-',
            'name' => 'Siswa Baru Dua',
            'gender' => 'P',
            'birth_date' => '02/02/2012',
        ],
    ], ImportService::MODE_UPDATE);

    expect($result->updated)->toBe(1)
        ->and($result->imported)->toBe(2)
        ->and($result->errors)->toBe([])
        ->and($existing->fresh()->nis)->toBe('810001')
        ->and($existing->fresh()->nisn)->toBe('910001')
        ->and($existing->fresh()->report_number)->toBe('RPT-00021')
        ->and(Learner::query()->where('name', 'Siswa Baru Satu')->firstOrFail()->nis)->toBeNull()
        ->and(Learner::query()->where('name', 'Siswa Baru Satu')->firstOrFail()->nisn)->toBeNull()
        ->and(Learner::query()->where('name', 'Siswa Baru Dua')->firstOrFail()->nis)->toBeNull()
        ->and(Learner::query()->where('name', 'Siswa Baru Dua')->firstOrFail()->nisn)->toBeNull();
});

it('memakai nama ibu untuk memecah nama dan tanggal lahir yang sama', function () {
    $program = Program::factory()->create();
    $first = Learner::factory()->create([
        'program_id' => $program->id,
        'nis' => null,
        'nisn' => null,
        'name' => 'Budi Santoso',
        'birth_date' => '2009-04-05',
        'mother_name' => 'Ibu Budi',
        'report_number' => 'RPT-00030',
    ]);
    $second = Learner::factory()->create([
        'program_id' => $program->id,
        'nis' => '555002',
        'nisn' => '666002',
        'name' => 'BUDI   santoso',
        'birth_date' => '2009-04-05',
        'mother_name' => 'Ibu Lain',
        'report_number' => 'RPT-00031',
    ]);

    $resolved = app(ImportService::class)->importLearners([[
        'program_id' => $program->id,
        'nis' => '555010',
        'nisn' => '666010',
        'name' => 'budi santoso',
        'birth_date' => '05/04/2009',
        'mother_name' => '  ibu   BUDI ',
        'report_number' => 'RPT-00032',
    ]], ImportService::MODE_UPDATE);

    expect($resolved->updated)->toBe(1)
        ->and($resolved->errors)->toBe([])
        ->and($first->fresh()->nis)->toBe('555010')
        ->and($first->fresh()->nisn)->toBe('666010')
        ->and($first->fresh()->report_number)->toBe('RPT-00032')
        ->and($second->fresh()->nis)->toBe('555002')
        ->and($second->fresh()->report_number)->toBe('RPT-00031');
});

it('menolak nama dan tanggal lahir yang tetap ganda', function () {
    $program = Program::factory()->create();
    $first = Learner::factory()->create([
        'nis' => null,
        'nisn' => null,
        'name' => 'Budi Santoso',
        'birth_date' => '2009-04-05',
        'mother_name' => 'Ibu Budi',
        'report_number' => 'RPT-00040',
    ]);
    $second = Learner::factory()->create([
        'nis' => null,
        'nisn' => null,
        'name' => 'Budi Santoso',
        'birth_date' => '2009-04-05',
        'mother_name' => 'Ibu Lain',
        'report_number' => 'RPT-00041',
    ]);

    $result = app(ImportService::class)->importLearners([[
        'program_id' => $program->id,
        'nis' => '555020',
        'nisn' => '666020',
        'name' => 'Budi Santoso',
        'birth_date' => '05-04-2009',
        'mother_name' => '-',
    ]], ImportService::MODE_UPDATE);

    expect($result->updated)->toBe(0)
        ->and($result->skipped)->toBe(1)
        ->and(json_encode($result->errors))->toContain('lebih dari satu siswa')
        ->and($first->fresh()->nis)->toBeNull()
        ->and($first->fresh()->report_number)->toBe('RPT-00040')
        ->and($second->fresh()->report_number)->toBe('RPT-00041');
});

it('menolak pembaruan jika nis atau nisn menunjuk siswa yang berbeda', function () {
    $program = Program::factory()->create();
    $first = Learner::factory()->create([
        'nis' => null,
        'nisn' => null,
        'name' => 'Citra Lestari',
        'birth_date' => '2007-08-09',
        'mother_name' => 'Ibu Citra',
        'address' => 'Alamat Citra',
        'phone' => '082222222222',
        'father_name' => 'Ayah Citra',
        'report_number' => 'RPT-00050',
    ]);
    $second = Learner::factory()->create([
        'nis' => '555030',
        'nisn' => '666030',
        'name' => 'Dewi Anggraini',
        'birth_date' => '2006-01-02',
        'report_number' => 'RPT-00051',
    ]);

    $result = app(ImportService::class)->importLearners([[
        'program_id' => $program->id,
        'nis' => '555030',
        'nisn' => '666030',
        'name' => 'Citra Lestari',
        'birth_date' => '09/08/2007',
        'mother_name' => 'Ibu Citra',
        'address' => '',
        'phone' => null,
        'father_name' => '-',
        'report_number' => 'RPT-00052',
    ]], ImportService::MODE_UPDATE);

    expect($result->updated)->toBe(0)
        ->and($result->skipped)->toBe(1)
        ->and(json_encode($result->errors))->toContain('Identitas bertentangan')
        ->and($first->fresh()->nis)->toBeNull()
        ->and($first->fresh()->address)->toBe('Alamat Citra')
        ->and($first->fresh()->phone)->toBe('082222222222')
        ->and($first->fresh()->father_name)->toBe('Ayah Citra')
        ->and($first->fresh()->report_number)->toBe('RPT-00050')
        ->and($second->fresh()->name)->toBe('Dewi Anggraini')
        ->and($second->fresh()->report_number)->toBe('RPT-00051');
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
