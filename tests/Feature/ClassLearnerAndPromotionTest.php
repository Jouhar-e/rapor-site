<?php

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Grade;
use App\Models\Learner;
use App\Models\PromotionMapping;
use App\Models\Semester;
use App\Services\PromotionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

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
