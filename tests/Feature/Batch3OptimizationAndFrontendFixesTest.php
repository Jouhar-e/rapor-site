<?php

use App\Filament\Pages\PromotionWizard;
use App\Filament\Pages\ReportLearners;
use App\Filament\Resources\Attendances\AttendanceResource;
use App\Filament\Resources\Grades\GradeResource;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Learner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin');
});

it('menambahkan index performa pada tabel-tabel utama melalui migration', function () {
    $expected = [
        'academic_years' => 'academic_years_archived_active_idx',
        'semesters' => 'semesters_is_active_idx',
        'learners' => ['learners_status_idx', 'learners_nisn_idx', 'learners_name_idx'],
        'grades' => ['grades_year_sem_status_idx', 'grades_lookup_idx'],
        'homeroom_notes' => 'homeroom_notes_lookup_idx',
        'audit_logs' => ['audit_logs_created_at_idx', 'audit_logs_model_idx'],
        'import_histories' => 'import_histories_type_created_idx',
    ];

    foreach ($expected as $table => $indexNames) {
        $names = collect(Schema::getIndexes($table))->pluck('name')->all();

        foreach ((array) $indexNames as $indexName) {
            expect($names)->toContain($indexName);
        }
    }
});

it('menyaring password dan remember_token dari AuditLogObserver saat User dibuat dan diperbarui', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $created = User::create([
        'name' => 'Audit User',
        'email' => 'audituser@example.com',
        'password' => 'SecretPass123!',
    ]);
    $created->remember_token = 'tokensecret';
    $created->save();

    $logs = AuditLog::where('model_type', User::class)
        ->where('model_id', $created->id)
        ->get();

    expect($logs)->not->toBeEmpty();

    foreach ($logs as $log) {
        expect($log->old_values ?? [])->not->toHaveKeys(['password', 'remember_token'])
            ->and($log->new_values ?? [])->not->toHaveKeys(['password', 'remember_token']);
    }
});

it('menerapkan batas validasi pada form nilai, presensi, dan tanggal tahun ajaran', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $admin->givePermissionTo([
        Permission::findOrCreate('grade.view'),
        Permission::findOrCreate('grade.create'),
        Permission::findOrCreate('attendance.view'),
        Permission::findOrCreate('attendance.create'),
    ]);
    $this->actingAs($admin);

    Livewire::test(GradeResource::getPages()['index']->getPage())
        ->mountAction('create')
        ->setActionData([
            'task_score' => 150,
            'pts_score' => -5,
        ])
        ->callMountedAction()
        ->assertHasActionErrors(['task_score', 'pts_score']);

    Livewire::test(AttendanceResource::getPages()['manage']->getPage())
        ->mountAction('create')
        ->setActionData([
            'sick' => -1,
            'permission' => -2,
            'absent' => -3,
        ])
        ->callMountedAction()
        ->assertHasActionErrors(['sick', 'permission', 'absent']);

    $sourceYear = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);

    Livewire::test(PromotionWizard::class)
        ->set('data.source_academic_year_id', $sourceYear->id)
        ->set('data.year_option', 'new')
        ->set('data.new_year_name', '2027/2028')
        ->set('data.new_year_start_date', '2027-07-15')
        ->set('data.new_year_end_date', '2027-07-01')
        ->call('save')
        ->assertHasFormErrors(['new_year_end_date']);
});

it('menampilkan badge status peserta didik dengan mapping yang sesuai dan memuat cleanup alpine', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $admin->givePermissionTo(Permission::findOrCreate('report.view'));
    $this->actingAs($admin);

    Learner::factory()->create(['name' => 'Siswa Aktif Uji', 'status' => 'aktif']);

    Livewire::test(ReportLearners::class)
        ->assertSuccessful()
        ->assertSee('Siswa Aktif Uji')
        ->assertSee('Aktif');

    $classLearnersView = file_get_contents(resource_path('views/filament/resources/classes/pages/manage-class-learners.blade.php'));
    $welcomeView = file_get_contents(resource_path('views/filament/widgets/welcome.blade.php'));

    expect($classLearnersView)->toContain('<script defer src=')
        ->and($classLearnersView)->toContain('destroy()')
        ->and($classLearnersView)->not->toContain("Livewire.hook('morphed'")
        ->and($welcomeView)->toContain('clearInterval(this.timer)');
});
