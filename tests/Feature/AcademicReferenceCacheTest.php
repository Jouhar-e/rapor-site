<?php

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\SchoolProfile;
use App\Models\Semester;
use App\Support\ReferenceDataCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
});

it('excludes inactive academic years from default options and allows historical options explicitly', function (): void {
    $activeYear = AcademicYear::factory()->create([
        'name' => '2025/2026',
        'is_active' => true,
        'is_archived' => false,
    ]);
    $inactiveYear = AcademicYear::factory()->create([
        'name' => '2024/2025',
        'is_active' => false,
        'is_archived' => false,
    ]);

    expect(ReferenceDataCache::academicYearOptions())
        ->toHaveKey($activeYear->id, '2025/2026')
        ->and(ReferenceDataCache::academicYearOptions())
        ->not->toHaveKey($inactiveYear->id)
        ->and(ReferenceDataCache::academicYears())
        ->toHaveCount(1)
        ->and(ReferenceDataCache::academicYearOptions(activeOnly: false))
        ->toHaveKey($inactiveYear->id, '2024/2025 (Nonaktif)');

    $inactiveYear->update(['is_active' => true]);

    expect(ReferenceDataCache::academicYearOptions())->toHaveKey($inactiveYear->id, '2024/2025');
});

it('invalidates cached academic year and semester options when reference models change', function (): void {
    $academicYear = AcademicYear::factory()->create([
        'name' => '2025/2026',
        'is_active' => true,
        'is_archived' => false,
    ]);
    $semester = Semester::factory()->create([
        'academic_year_id' => $academicYear->id,
        'name' => 'Ganjil',
        'is_active' => true,
    ]);
    $inactiveSemester = Semester::factory()->create([
        'academic_year_id' => $academicYear->id,
        'name' => 'Genap Nonaktif',
        'is_active' => false,
    ]);

    expect(ReferenceDataCache::academicYearOptions())->toHaveKey($academicYear->id, '2025/2026')
        ->and(ReferenceDataCache::semesterOptions($academicYear->id))->toHaveKey($semester->id, 'Ganjil')
        ->and(ReferenceDataCache::semesterOptions($academicYear->id))->not->toHaveKey($inactiveSemester->id)
        ->and(ReferenceDataCache::semesterOptions($academicYear->id, activeOnly: false))
        ->toHaveKey($inactiveSemester->id, 'Genap Nonaktif (Nonaktif)')
        ->and(ReferenceDataCache::semesters($academicYear->id)[0])->toBeArray()
        ->and(ReferenceDataCache::academicYears())->toBeArray()
        ->and(ReferenceDataCache::activeAcademicYear())->toBeArray()
        ->and(ReferenceDataCache::activeSemesterForYear($academicYear->id))->toBeArray();

    $academicYear->update(['name' => '2026/2027']);
    $semester->update(['name' => 'Genap']);

    expect(ReferenceDataCache::academicYearOptions())->toHaveKey($academicYear->id, '2026/2027')
        ->and(ReferenceDataCache::semesterOptions($academicYear->id))->toHaveKey($semester->id, 'Genap');

    $semester->update(['is_active' => false]);

    expect(ReferenceDataCache::semesterOptions($academicYear->id))->not->toHaveKey($semester->id)
        ->and(ReferenceDataCache::semesterOptions($academicYear->id, activeOnly: false))
        ->toHaveKey($semester->id, 'Genap (Nonaktif)');

    $semester->update(['is_active' => true]);

    expect(ReferenceDataCache::semesterOptions($academicYear->id))->toHaveKey($semester->id, 'Genap');

    $semester->delete();

    expect(ReferenceDataCache::semesterOptions($academicYear->id))->toBe([])
        ->and(ReferenceDataCache::semesterOptions($academicYear->id, activeOnly: false))
        ->toHaveKey($inactiveSemester->id, 'Genap Nonaktif (Nonaktif)');
});

it('invalidates the cached school profile after it is saved or deleted', function (): void {
    $school = SchoolProfile::factory()->create(['name' => 'PKBM Awal']);

    expect(ReferenceDataCache::schoolProfile())->toBeArray()
        ->and(ReferenceDataCache::schoolProfile()['name'])->toBe('PKBM Awal');

    $school->update(['name' => 'PKBM Terbaru']);

    expect(ReferenceDataCache::schoolProfile()['name'])->toBe('PKBM Terbaru');

    $school->delete();

    expect(ReferenceDataCache::schoolProfile())->toBeNull();
});

it('excludes archived classes and returns class options in natural order', function (): void {
    $classNames = [
        'Kelas 10 A',
        'Kelas 7',
        'Kelas 10',
        'Kelas 2',
        'Kelas 11 A',
    ];
    $classes = collect($classNames)->mapWithKeys(fn (string $name): array => [
        $name => Classes::factory()->create(['name' => $name]),
    ]);
    $archivedClass = Classes::factory()->create([
        'name' => 'Kelas 9',
        'is_archived' => true,
    ]);

    expect(array_values(ReferenceDataCache::classOptions()))
        ->toBe(['Kelas 2', 'Kelas 7', 'Kelas 10', 'Kelas 10 A', 'Kelas 11 A'])
        ->and(ReferenceDataCache::classOptions())
        ->not->toHaveKey($archivedClass->id)
        ->and(ReferenceDataCache::classOptions(includeArchived: true))
        ->toHaveKey($archivedClass->id, 'Kelas 9 (Arsip)');

    $activeClass = $classes['Kelas 10'];
    $activeClass->update(['is_archived' => true]);

    expect(ReferenceDataCache::classOptions())->not->toHaveKey($activeClass->id)
        ->and(ReferenceDataCache::classOptions(includeArchived: true))
        ->toHaveKey($activeClass->id, 'Kelas 10 (Arsip)');
});

it('creates composite indexes for academic list and report queries', function (): void {
    $gradeIndexes = collect(Schema::getIndexes('grades'))->pluck('name');
    $attendanceIndexes = collect(Schema::getIndexes('attendances'))->pluck('name');
    $extracurricularIndexes = collect(Schema::getIndexes('learner_extracurriculars'))->pluck('name');
    $homeroomNoteIndexes = collect(Schema::getIndexes('homeroom_notes'))->pluck('name');
    $classLearnerIndexes = collect(Schema::getIndexes('class_learners'))->pluck('name');
    $homeroomTeacherIndexes = collect(Schema::getIndexes('homeroom_teachers'))->pluck('name');

    expect($gradeIndexes)->toContain('grades_year_sem_learner_idx', 'grades_year_sem_subject_idx')
        ->and($attendanceIndexes)->toContain('attendances_year_sem_learner_idx')
        ->and($extracurricularIndexes)->toContain('learner_extra_year_sem_learner_idx')
        ->and($homeroomNoteIndexes)->toContain('homeroom_notes_year_sem_learner_idx')
        ->and($classLearnerIndexes)->toContain('class_learners_year_class_learner_idx')
        ->and($homeroomTeacherIndexes)->toContain('homeroom_teachers_year_class_user_idx');
});
