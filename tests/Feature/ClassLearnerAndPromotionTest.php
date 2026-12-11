<?php

use App\Filament\Pages\ReportPromotions;
use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Grade;
use App\Models\Learner;
use App\Models\Program;
use App\Models\PromotionMapping;
use App\Models\Semester;
use App\Models\User;
use App\Services\PromotionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('mencegah siswa terdaftar dua kali pada tahun ajaran yang sama', function () {
    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $learner = Learner::factory()->create();
    $firstClass = Classes::factory()->create();
    $secondClass = Classes::factory()->create();

    ClassLearner::create([
        'learner_id' => $learner->id,
        'class_id' => $firstClass->id,
        'academic_year_id' => $year->id,
    ]);

    expect(fn () => ClassLearner::create([
        'learner_id' => $learner->id,
        'class_id' => $secondClass->id,
        'academic_year_id' => $year->id,
    ]))->toThrow(QueryException::class);

    expect(ClassLearner::where('learner_id', $learner->id)
        ->where('academic_year_id', $year->id)
        ->count())->toBe(1);
});

it('menampilkan siswa yang sama pada ganjil dan genap cukup dengan filter tahun ajaran', function () {
    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $ganjil = Semester::factory()->create(['academic_year_id' => $year->id, 'name' => 'Ganjil']);
    $genap = Semester::factory()->create(['academic_year_id' => $year->id, 'name' => 'Genap']);
    $class = Classes::factory()->create();
    $learner = Learner::factory()->create();

    ClassLearner::create([
        'learner_id' => $learner->id,
        'class_id' => $class->id,
        'academic_year_id' => $year->id,
    ]);

    foreach ([$ganjil, $genap] as $semester) {
        $visibleLearnerIds = Learner::whereHas('classLearners', fn ($query) => $query
            ->where('academic_year_id', $year->id))
            ->pluck('id');

        expect($visibleLearnerIds)->toContain($learner->id);

        Grade::factory()->create([
            'learner_id' => $learner->id,
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
        ]);
    }

    expect($learner->grades()->whereIn('semester_id', [$ganjil->id, $genap->id])->count())->toBe(2);
});

it('memindahkan siswa ke tahun baru dan mengarsipkan tahun lama', function () {
    $oldYear = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $newYear = AcademicYear::factory()->create(['is_active' => false, 'is_archived' => false]);
    $sourceClass = Classes::factory()->create();
    $destinationClass = Classes::factory()->create();
    $learner = Learner::factory()->create(['status' => 'aktif']);

    ClassLearner::create([
        'learner_id' => $learner->id,
        'class_id' => $sourceClass->id,
        'academic_year_id' => $oldYear->id,
    ]);

    PromotionMapping::create([
        'source_class_id' => $sourceClass->id,
        'destination_class_id' => $destinationClass->id,
        'academic_year_id' => $oldYear->id,
    ]);

    $service = app(PromotionService::class);
    $results = $service->executePromotions($oldYear, $newYear);
    $service->archiveYear($oldYear);

    expect($results)->toHaveCount(1)
        ->and($results[0]['count'])->toBe(1)
        ->and(ClassLearner::where('learner_id', $learner->id)
            ->where('academic_year_id', $newYear->id)
            ->where('class_id', $destinationClass->id)
            ->exists())->toBeTrue()
        ->and($oldYear->fresh()->is_archived)->toBeTrue()
        ->and(AcademicYear::where('is_archived', false)->pluck('id'))->not->toContain($oldYear->id);
});

it('menyarankan cohort tujuan dengan mempertahankan huruf rombel A sampai D', function () {
    $year = AcademicYear::factory()->create();
    $program = Program::factory()->create(['code' => 'PB', 'name' => 'Paket B']);
    $learners = collect(range('A', 'D'))->map(fn (string $section) => [
        'class' => Classes::factory()->create([
            'program_id' => $program->id,
            'name' => "Kelas 10 {$section}",
        ]),
        'learner' => Learner::factory()->create(['program_id' => $program->id]),
    ]);

    foreach ($learners as $row) {
        ClassLearner::create([
            'learner_id' => $row['learner']->id,
            'class_id' => $row['class']->id,
            'academic_year_id' => $year->id,
        ]);
    }

    Classes::factory()->create(['program_id' => $program->id, 'name' => 'Kelas 11 A']);
    Classes::factory()->create(['program_id' => $program->id, 'name' => 'Kelas 11 B']);

    $suggestions = app(PromotionService::class)->suggestMappings($year);
    $destinationNames = Classes::whereIn(
        'id',
        collect($suggestions)->pluck('destination_class_id'),
    )->orderBy('name')->pluck('name')->all();

    expect($destinationNames)->toBe([
        'Kelas 11 A',
        'Kelas 11 B',
        'Kelas 11 C',
        'Kelas 11 D',
    ]);
});

it('menyarankan kelas tingkat berikutnya tanpa akhiran huruf rombel', function () {
    $program = Program::factory()->create(['code' => 'PC', 'name' => 'Paket C']);
    $sourceClass = Classes::factory()->create([
        'program_id' => $program->id,
        'name' => 'Kelas 10',
    ]);

    $destinationClass = app(PromotionService::class)->suggestDestinationClass($sourceClass);

    expect($destinationClass)->not->toBeNull()
        ->and($destinationClass->name)->toBe('Kelas 11')
        ->and($destinationClass->program_id)->toBe($program->id);
});

it('mencatat kelulusan Paket B pindah sekolah tanpa membuat penempatan tahun baru', function () {
    $sourceYear = AcademicYear::factory()->create();
    $targetYear = AcademicYear::factory()->create(['is_active' => false]);
    $paketB = Program::factory()->create(['code' => 'PB', 'name' => 'Paket B']);
    $sourceClass = Classes::factory()->create([
        'program_id' => $paketB->id,
        'name' => 'Kelas 9 A',
    ]);
    $learner = Learner::factory()->create([
        'program_id' => $paketB->id,
        'status' => 'aktif',
    ]);
    $sourcePlacement = ClassLearner::create([
        'learner_id' => $learner->id,
        'class_id' => $sourceClass->id,
        'academic_year_id' => $sourceYear->id,
    ]);
    $mapping = PromotionMapping::create([
        'source_class_id' => $sourceClass->id,
        'destination_class_id' => null,
        'academic_year_id' => $sourceYear->id,
    ]);

    app(PromotionService::class)->executePromotions($sourceYear, $targetYear, [
        $learner->id => PromotionMapping::STATUS_GRADUATED_EXTERNAL,
    ]);

    expect($learner->fresh()->status)->toBe('alumni')
        ->and(ClassLearner::where('learner_id', $learner->id)
            ->where('academic_year_id', $targetYear->id)
            ->exists())->toBeFalse()
        ->and($sourcePlacement->fresh())->not->toBeNull()
        ->and(DB::table('promotion_results')
            ->where('promotion_mapping_id', $mapping->id)
            ->where('learner_id', $learner->id)
            ->where('status', PromotionMapping::STATUS_GRADUATED_EXTERNAL)
            ->exists())->toBeTrue()
        ->and(PromotionMapping::statusLabel(PromotionMapping::STATUS_GRADUATED_EXTERNAL))
        ->toBe('Lulus - Pindah ke SMA/SMK');
});

it('meluluskan siswa Paket B yang melanjutkan dan menempatkannya di Paket C', function () {
    $sourceYear = AcademicYear::factory()->create();
    $targetYear = AcademicYear::factory()->create(['is_active' => false]);
    $paketB = Program::factory()->create(['code' => 'PB', 'name' => 'Paket B']);
    $paketC = Program::factory()->create(['code' => 'PC', 'name' => 'Paket C']);
    $sourceClass = Classes::factory()->create([
        'program_id' => $paketB->id,
        'name' => 'Kelas 9 B',
    ]);
    $destinationClass = Classes::factory()->create([
        'program_id' => $paketC->id,
        'name' => 'Kelas 10 B',
    ]);
    $learner = Learner::factory()->create([
        'program_id' => $paketB->id,
        'status' => 'aktif',
    ]);
    ClassLearner::create([
        'learner_id' => $learner->id,
        'class_id' => $sourceClass->id,
        'academic_year_id' => $sourceYear->id,
    ]);
    $mapping = PromotionMapping::create([
        'source_class_id' => $sourceClass->id,
        'destination_class_id' => $destinationClass->id,
        'academic_year_id' => $sourceYear->id,
    ]);

    app(PromotionService::class)->executePromotions($sourceYear, $targetYear, [
        $learner->id => PromotionMapping::STATUS_GRADUATED_CONTINUE_PAKET_C,
    ]);

    expect($learner->fresh()->program_id)->toBe($paketC->id)
        ->and($learner->fresh()->status)->toBe('aktif')
        ->and(ClassLearner::where('learner_id', $learner->id)
            ->where('academic_year_id', $sourceYear->id)
            ->where('class_id', $sourceClass->id)
            ->exists())->toBeTrue()
        ->and(ClassLearner::where('learner_id', $learner->id)
            ->where('academic_year_id', $targetYear->id)
            ->where('class_id', $destinationClass->id)
            ->exists())->toBeTrue()
        ->and(DB::table('promotion_results')
            ->where('promotion_mapping_id', $mapping->id)
            ->where('status', PromotionMapping::STATUS_GRADUATED_CONTINUE_PAKET_C)
            ->exists())->toBeTrue();
});

it('meluluskan siswa Kelas 12 Paket C tanpa membuat penempatan di tahun tujuan', function () {
    $sourceYear = AcademicYear::factory()->create();
    $targetYear = AcademicYear::factory()->create(['is_active' => false]);
    $paketC = Program::factory()->create(['code' => 'PC', 'name' => 'Paket C']);
    $sourceClass = Classes::factory()->create([
        'program_id' => $paketC->id,
        'name' => 'Kelas 12 D',
    ]);
    $learner = Learner::factory()->create([
        'program_id' => $paketC->id,
        'status' => 'aktif',
    ]);
    ClassLearner::create([
        'learner_id' => $learner->id,
        'class_id' => $sourceClass->id,
        'academic_year_id' => $sourceYear->id,
    ]);
    $mapping = PromotionMapping::create([
        'source_class_id' => $sourceClass->id,
        'destination_class_id' => $sourceClass->id,
        'academic_year_id' => $sourceYear->id,
    ]);

    app(PromotionService::class)->executePromotions($sourceYear, $targetYear);

    expect($learner->fresh()->status)->toBe('alumni')
        ->and(ClassLearner::where('learner_id', $learner->id)
            ->where('academic_year_id', $targetYear->id)
            ->exists())->toBeFalse()
        ->and(DB::table('promotion_results')
            ->where('promotion_mapping_id', $mapping->id)
            ->where('status', PromotionMapping::STATUS_GRADUATED)
            ->exists())->toBeTrue();
});

it('menampilkan status kelulusan per peserta didik pada laporan promosi', function () {
    $permission = Permission::findOrCreate('report.view', 'web');
    $adminRole = Role::findOrCreate('admin', 'web');
    $adminRole->givePermissionTo($permission);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $this->actingAs($admin);

    $sourceYear = AcademicYear::factory()->create(['name' => '2025/2026']);
    $targetYear = AcademicYear::factory()->create(['name' => '2026/2027']);
    $program = Program::factory()->create(['code' => 'PC', 'name' => 'Paket C']);
    $sourceClass = Classes::factory()->create(['program_id' => $program->id, 'name' => 'Kelas 9 B']);
    $destinationClass = Classes::factory()->create(['program_id' => $program->id, 'name' => 'Kelas 10 B']);
    $learner = Learner::factory()->create(['name' => 'Warga Didik Uji']);
    $mapping = PromotionMapping::create([
        'source_class_id' => $sourceClass->id,
        'destination_class_id' => $destinationClass->id,
        'academic_year_id' => $sourceYear->id,
        'promoted_at' => now(),
    ]);

    DB::table('promotion_results')->insert([
        'promotion_mapping_id' => $mapping->id,
        'learner_id' => $learner->id,
        'target_academic_year_id' => $targetYear->id,
        'status' => PromotionMapping::STATUS_GRADUATED_CONTINUE_PAKET_C,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Livewire::test(ReportPromotions::class)
        ->set('filters.academic_year_id', $sourceYear->id)
        ->assertSee($learner->name)
        ->assertSee('Lulus - Lanjut Paket C')
        ->assertSee('2025/2026')
        ->assertSee('2026/2027');
});
