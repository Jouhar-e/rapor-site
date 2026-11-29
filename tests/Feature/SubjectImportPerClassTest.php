<?php

use App\Filament\Pages\ImportSubject;
use App\Models\Classes;
use App\Models\Subject;
use App\Services\ImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin');
});

it('menghasilkan kode berbeda untuk kelas dengan nomor angka sama', function () {
    $classA = Classes::factory()->create(['name' => 'Kelas 10 A']);
    $classC = Classes::factory()->create(['name' => 'Kelas 10 C']);

    $generateCode = new ReflectionMethod(ImportSubject::class, 'generateSubjectCode');
    $page = new ImportSubject;

    $codeA = $generateCode->invoke($page, 'Matematika', $classA->id, $classA->name, []);
    $codeC = $generateCode->invoke($page, 'Matematika', $classC->id, $classC->name, [$codeA]);

    expect($codeA)->toBe('MAT-10A')
        ->and($codeC)->toBe('MAT-10C');
});

it('mengimport mapel ke dua kelas tanpa memindahkan mapel kelas pertama', function () {
    $classA = Classes::factory()->create(['name' => 'Kelas 10 A']);
    $classC = Classes::factory()->create(['name' => 'Kelas 10 C']);

    $service = app(ImportService::class);

    $service->importSubjects([
        ['code' => 'MAT-10A', 'name' => 'Matematika', 'class_id' => $classA->id],
    ]);
    $service->importSubjects([
        ['code' => 'MAT-10C', 'name' => 'Matematika', 'class_id' => $classC->id],
    ]);

    expect(Subject::where('class_id', $classA->id)->first()?->name)->toBe('Matematika')
        ->and(Subject::where('class_id', $classC->id)->first()?->name)->toBe('Matematika');
});

it('menolak kode yang sudah dipakai kelas lain tanpa memindahkan mapel', function () {
    $classA = Classes::factory()->create(['name' => 'Kelas 10 A']);
    $classC = Classes::factory()->create(['name' => 'Kelas 10 C']);

    $service = app(ImportService::class);

    $service->importSubjects([
        ['code' => 'MAT-10A', 'name' => 'Matematika', 'class_id' => $classA->id],
    ]);

    $result = $service->importSubjects([
        ['code' => 'MAT-10A', 'name' => 'Matematika', 'class_id' => $classC->id],
    ]);

    expect($result->skipped)->toBe(1)
        ->and(Subject::where('class_id', $classA->id)->count())->toBe(1)
        ->and(Subject::where('class_id', $classC->id)->count())->toBe(0);
});

it('memperbarui mapel di kelas yang sama tanpa membuat duplikat', function () {
    $classA = Classes::factory()->create(['name' => 'Kelas 10 A']);

    $service = app(ImportService::class);

    $service->importSubjects([
        ['code' => 'MAT-10A', 'name' => 'Matematika', 'class_id' => $classA->id],
    ]);

    $result = $service->importSubjects([
        ['code' => 'MAT-10A', 'name' => 'Matematika', 'class_id' => $classA->id, 'description' => 'Keterangan baru'],
    ]);

    expect($result->updated)->toBe(1)
        ->and(Subject::count())->toBe(1)
        ->and(Subject::first()?->description)->toBe('Keterangan baru');
});
