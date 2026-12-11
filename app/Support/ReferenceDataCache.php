<?php

namespace App\Support;

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\SchoolProfile;
use App\Models\Semester;
use Illuminate\Support\Facades\Cache;

final class ReferenceDataCache
{
    private const VERSION_KEY = 'academic-reference-data:version';

    private const TTL_MINUTES = 360;

    /** @return array<int, array<string, mixed>> */
    public static function academicYears(bool $activeOnly = true): array
    {
        return Cache::remember(
            self::key('academic-years:'.(int) $activeOnly),
            now()->addMinutes(self::TTL_MINUTES),
            fn (): array => AcademicYear::query()
                ->when($activeOnly, fn ($query) => $query
                    ->where('is_active', true)
                    ->where('is_archived', false))
                ->orderByDesc('name')
                ->get(['id', 'name', 'is_active', 'is_archived'])
                ->toArray(),
        );
    }

    /** @return array<int|string, string> */
    public static function academicYearOptions(bool $activeOnly = true): array
    {
        return collect(self::academicYears($activeOnly))
            ->mapWithKeys(fn (array $year): array => [
                $year['id'] => $year['name'].($year['is_archived']
                    ? ' (Arsip)'
                    : (! $year['is_active'] ? ' (Nonaktif)' : '')),
            ])
            ->all();
    }

    /** @return array<string, mixed>|null */
    public static function activeAcademicYear(): ?array
    {
        return self::academicYears(activeOnly: true)[0] ?? null;
    }

    /** @return array<int, array<string, mixed>> */
    public static function semesters(?int $academicYearId = null, bool $activeOnly = true): array
    {
        return Cache::remember(
            self::key('semester-records:'.($academicYearId ?? 'all').':'.(int) $activeOnly),
            now()->addMinutes(self::TTL_MINUTES),
            fn (): array => Semester::query()
                ->when(! $activeOnly, fn ($query) => $query->withoutGlobalScopes())
                ->with([
                    'academicYear' => fn ($query) => $query
                        ->when(! $activeOnly, fn ($academicYear) => $academicYear->withoutGlobalScopes())
                        ->select(['id', 'is_archived', 'is_active']),
                ])
                ->when($activeOnly, fn ($query) => $query->whereHas(
                    'academicYear',
                    fn ($academicYear) => $academicYear->where('is_archived', false),
                ))
                ->when($academicYearId, fn ($query) => $query->where('academic_year_id', $academicYearId))
                ->when($activeOnly, fn ($query) => $query->where('is_active', true))
                ->orderBy('name')
                ->get(['id', 'academic_year_id', 'name', 'is_active'])
                ->toArray(),
        );
    }

    /** @return array<int|string, string> */
    public static function semesterOptions(?int $academicYearId = null, bool $activeOnly = true): array
    {
        return collect(self::semesters($academicYearId, $activeOnly))
            ->mapWithKeys(fn (array $semester): array => [
                $semester['id'] => $semester['name'].(
                    ($semester['academic_year']['is_archived'] ?? false)
                        ? ' (Arsip)'
                        : ((! $semester['is_active'] || ! ($semester['academic_year']['is_active'] ?? true))
                            ? ' (Nonaktif)'
                            : '')
                ),
            ])
            ->all();
    }

    /** @return array<string, mixed>|null */
    public static function activeSemesterForYear(int $academicYearId): ?array
    {
        $semester = Cache::remember(
            self::key('active-semester:'.$academicYearId),
            now()->addMinutes(self::TTL_MINUTES),
            fn (): array => Semester::query()
                ->where('academic_year_id', $academicYearId)
                ->where('is_active', true)
                ->whereHas('academicYear', fn ($query) => $query->where('is_archived', false))
                ->first()
                ?->toArray() ?? [],
        );

        return $semester ?: null;
    }

    /**
     * @param  array<int, int|string>|null  $classIds
     * @return array<int, array<string, mixed>>
     */
    public static function classes(
        ?int $academicYearId = null,
        ?array $classIds = null,
        bool $includeArchived = false,
    ): array {
        $normalizedClassIds = $classIds === null
            ? null
            : collect($classIds)->map(fn ($id): int => (int) $id)->unique()->sort()->values()->all();
        $classScope = $normalizedClassIds === null
            ? 'all'
            : hash('sha256', json_encode($normalizedClassIds, JSON_THROW_ON_ERROR));

        return Cache::remember(
            self::key('classes:'.($academicYearId ?? 'all').':'.$classScope.':'.(int) $includeArchived),
            now()->addMinutes(self::TTL_MINUTES),
            fn (): array => Classes::query()
                ->when(! $includeArchived, fn ($query) => $query->where('is_archived', false))
                ->when($academicYearId, fn ($query) => $query->whereHas(
                    'classLearners',
                    fn ($classLearners) => $classLearners->where('academic_year_id', $academicYearId),
                ))
                ->when($normalizedClassIds !== null, fn ($query) => $query->whereIn('id', $normalizedClassIds))
                ->get()
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->toArray(),
        );
    }

    /** @param  array<int, int|string>|null  $classIds
     * @return array<int|string, string>
     */
    public static function classOptions(
        ?int $academicYearId = null,
        ?array $classIds = null,
        bool $includeArchived = false,
    ): array {
        return collect(self::classes($academicYearId, $classIds, $includeArchived))
            ->mapWithKeys(fn (array $class): array => [
                $class['id'] => $class['name'].(
                    $class['is_archived']
                        ? ' (Arsip)'
                        : ($includeArchived && $class['status'] !== 'aktif' ? ' (Nonaktif)' : '')
                ),
            ])
            ->all();
    }

    /** @return array<string, mixed>|null */
    public static function schoolProfile(): ?array
    {
        $school = Cache::remember(
            self::key('school-profile'),
            now()->addMinutes(self::TTL_MINUTES),
            fn (): array => SchoolProfile::query()->first()?->toArray() ?? [],
        );

        return $school ?: null;
    }

    public static function invalidate(): void
    {
        Cache::add(self::VERSION_KEY, 1, now()->addYears(5));
        Cache::increment(self::VERSION_KEY);
    }

    private static function key(string $name): string
    {
        Cache::add(self::VERSION_KEY, 1, now()->addYears(5));

        return 'academic-reference-data:v'.Cache::get(self::VERSION_KEY, 1).':'.$name;
    }
}
