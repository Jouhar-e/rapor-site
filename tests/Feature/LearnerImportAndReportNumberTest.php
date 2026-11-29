<?php

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Learner;
use App\Models\Program;
use App\Models\SchoolProfile;
use App\Models\Semester;
use App\Services\ImportService;
use App\Services\ReportCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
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
