<?php

use App\Filament\Pages\ReportLearners;
use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Learner;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $permission = Permission::findOrCreate('report.view');
    $role = Role::findOrCreate('admin');

    $this->admin = User::factory()->create();
    $this->admin->assignRole($role);
    $this->admin->givePermissionTo($permission);
});

it('menampilkan status dan jenis kelamin tutor yang sebenarnya pada laporan', function () {
    Tutor::factory()->create([
        'name' => 'Tutor Uji Laporan',
        'gender' => 'L',
        'is_active' => true,
    ]);

    $this->actingAs($this->admin)
        ->get(route('filament.admin.pages.report-tutors'))
        ->assertSuccessful()
        ->assertSee('Tutor Uji Laporan')
        ->assertSee('Laki-laki')
        ->assertSee('Aktif');
});

it('menampilkan status siswa pada laporan peserta didik', function () {
    Learner::factory()->create([
        'name' => 'Siswa Uji Laporan',
        'status' => 'aktif',
    ]);

    $this->actingAs($this->admin)
        ->get(route('filament.admin.pages.report-learners'))
        ->assertSuccessful()
        ->assertSee('Siswa Uji Laporan')
        ->assertSee('Aktif');
});

it('menyertakan kolom kelas pada export laporan peserta didik', function () {
    $academicYear = AcademicYear::factory()->create([
        'is_active' => true,
        'is_archived' => false,
    ]);
    $class = Classes::factory()->create(['name' => 'Kelas Uji Export']);
    $learner = Learner::factory()->create(['name' => 'Siswa Uji Export']);

    ClassLearner::factory()->create([
        'learner_id' => $learner->id,
        'class_id' => $class->id,
        'academic_year_id' => $academicYear->id,
    ]);

    $page = new ReportLearners;
    $page->filters = [];

    ob_start();
    $page->exportCsv()->sendContent();
    $content = ob_get_clean();

    $path = tempnam(sys_get_temp_dir(), 'rapor-export-');
    file_put_contents($path, $content);

    $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, false, false);
    unlink($path);

    expect($rows[0][4])->toBe('Kelas')
        ->and($rows[1][2])->toBe('Siswa Uji Export')
        ->and($rows[1][4])->toBe('Kelas Uji Export');
});
