<?php

use App\Filament\Pages\ReportGrades;
use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\Semester;
use App\Models\User;
use App\Support\ReferenceDataCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
});

it('keeps operational options active-only and includes labeled archived options for reports', function (): void {
    $activeYear = AcademicYear::factory()->create([
        'name' => '2026/2027',
        'is_active' => true,
        'is_archived' => false,
    ]);
    $inactiveYear = AcademicYear::factory()->create([
        'name' => '2025/2026',
        'is_active' => false,
        'is_archived' => false,
    ]);
    $archivedYear = AcademicYear::factory()->create([
        'name' => '2024/2025',
        'is_active' => false,
        'is_archived' => true,
    ]);
    $activeSemester = Semester::factory()->create([
        'academic_year_id' => $activeYear->id,
        'name' => 'Ganjil',
        'is_active' => true,
    ]);
    $inactiveSemester = Semester::factory()->create([
        'academic_year_id' => $activeYear->id,
        'name' => 'Genap',
        'is_active' => false,
    ]);
    $archivedSemester = Semester::factory()->create([
        'academic_year_id' => $archivedYear->id,
        'name' => 'Semester Arsip',
        'is_active' => true,
    ]);
    $activeClass = Classes::factory()->create([
        'name' => 'Kelas 10',
        'status' => 'aktif',
        'is_archived' => false,
    ]);
    $inactiveClass = Classes::factory()->create([
        'name' => 'Kelas 9',
        'status' => 'nonaktif',
        'is_archived' => false,
    ]);
    $archivedClass = Classes::factory()->create([
        'name' => 'Kelas 8',
        'status' => 'aktif',
        'is_archived' => true,
    ]);

    expect(ReferenceDataCache::academicYearOptions())
        ->toBe([$activeYear->id => '2026/2027'])
        ->and(ReferenceDataCache::academicYearOptions(activeOnly: false))
        ->toBe([
            $activeYear->id => '2026/2027',
            $inactiveYear->id => '2025/2026 (Nonaktif)',
            $archivedYear->id => '2024/2025 (Arsip)',
        ])
        ->and(ReferenceDataCache::semesterOptions($activeYear->id))
        ->toBe([$activeSemester->id => 'Ganjil'])
        ->and(ReferenceDataCache::semesterOptions(activeOnly: false))
        ->toMatchArray([
            $activeSemester->id => 'Ganjil',
            $inactiveSemester->id => 'Genap (Nonaktif)',
            $archivedSemester->id => 'Semester Arsip (Arsip)',
        ])
        ->and(ReferenceDataCache::classOptions())
        ->toMatchArray([
            $activeClass->id => 'Kelas 10',
            $inactiveClass->id => 'Kelas 9',
        ])
        ->and(ReferenceDataCache::classOptions(includeArchived: true))
        ->toMatchArray([
            $activeClass->id => 'Kelas 10',
            $inactiveClass->id => 'Kelas 9 (Nonaktif)',
            $archivedClass->id => 'Kelas 8 (Arsip)',
        ]);
});

it('allows an archived year to be selected on the grades report', function (): void {
    $permission = Permission::findOrCreate('report.view', 'web');
    $adminRole = Role::findOrCreate('admin', 'web');
    $adminRole->givePermissionTo($permission);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $this->actingAs($admin);

    $archivedYear = AcademicYear::factory()->create([
        'name' => '2024/2025',
        'is_active' => false,
        'is_archived' => true,
    ]);
    Semester::factory()->create([
        'academic_year_id' => $archivedYear->id,
        'name' => 'Semester Arsip',
        'is_active' => false,
    ]);
    Classes::factory()->create([
        'name' => 'Kelas Arsip',
        'is_archived' => true,
    ]);

    Livewire::test(ReportGrades::class)
        ->assertSuccessful()
        ->set('filters.academic_year_id', $archivedYear->id)
        ->assertSuccessful();
});
