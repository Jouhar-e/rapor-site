<?php

use App\Filament\Pages\ImportAttendance;
use App\Filament\Pages\ImportExtracurricular;
use App\Filament\Pages\ImportHomeroomNote;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Extracurricular;
use App\Models\HomeroomNote;
use App\Models\HomeroomTeacher;
use App\Models\Learner;
use App\Models\LearnerExtracurricular;
use App\Models\Semester;
use App\Models\User;
use App\Services\ImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Role::findOrCreate('admin');
    Role::findOrCreate('tutor');
    Permission::findOrCreate('import.attendance');
    Permission::findOrCreate('import.extracurricular');
    Permission::findOrCreate('import.homeroom-note');
});

function createFakeXlsxUpload(string $filename, array $rows): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->fromArray($rows);

    $tempPath = tempnam(sys_get_temp_dir(), 'academic_import_test_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tempPath);
    $content = (string) file_get_contents($tempPath);
    @unlink($tempPath);

    return UploadedFile::fake()->createWithContent($filename, $content);
}

it('menghasilkan nama file template sesuai nama kelas yang dipilih pada presensi, ekstrakurikuler, dan catatan wali kelas', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $admin->givePermissionTo(['import.attendance', 'import.extracurricular', 'import.homeroom-note']);
    $this->actingAs($admin);

    $class = Classes::factory()->create(['name' => 'Paket C / X-A']);

    $attendanceResponse = $this->get(route('attendance.template', ['class' => $class->id]))->assertSuccessful();
    expect($attendanceResponse->headers->get('Content-Disposition'))->toContain('template_presensi_Paket_C_X-A.xlsx');

    $extraResponse = $this->get(route('extracurricular.template', ['class' => $class->id]))->assertSuccessful();
    expect($extraResponse->headers->get('Content-Disposition'))->toContain('template_ekstrakurikuler_Paket_C_X-A.xlsx');

    $noteResponse = $this->get(route('homeroom-note.template', ['class' => $class->id]))->assertSuccessful();
    expect($noteResponse->headers->get('Content-Disposition'))->toContain('template_catatan_wali_kelas_Paket_C_X-A.xlsx');

    Livewire::test(ImportAttendance::class)
        ->set('data.class_id', $class->id)
        ->tap(fn ($test) => expect($test->instance()->getCachedHeaderActions()[0]->getUrl())->toBe(route('attendance.template', ['class' => $class->id])));

    Livewire::test(ImportExtracurricular::class)
        ->set('data.class_id', $class->id)
        ->tap(fn ($test) => expect($test->instance()->getCachedHeaderActions()[0]->getUrl())->toBe(route('extracurricular.template', ['class' => $class->id])));

    Livewire::test(ImportHomeroomNote::class)
        ->set('data.class_id', $class->id)
        ->tap(fn ($test) => expect($test->instance()->getCachedHeaderActions()[0]->getUrl())->toBe(route('homeroom-note.template', ['class' => $class->id])));
});

it('membatasi opsi kelas dan mengisi default kelas tunggal untuk tutor pada 3 halaman impor akademik', function () {
    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $classA = Classes::factory()->create(['name' => 'Kelas Binaan A']);
    $classB = Classes::factory()->create(['name' => 'Kelas Lain B']);

    $tutor = User::factory()->create();
    $tutor->assignRole('tutor');
    $tutor->givePermissionTo(['import.attendance', 'import.extracurricular', 'import.homeroom-note']);
    HomeroomTeacher::factory()->create([
        'user_id' => $tutor->id,
        'class_id' => $classA->id,
        'academic_year_id' => $year->id,
    ]);

    $this->actingAs($tutor);

    foreach ([ImportAttendance::class, ImportExtracurricular::class, ImportHomeroomNote::class] as $pageClass) {
        $component = Livewire::test($pageClass)
            ->assertSuccessful()
            ->assertSet('data.class_id', $classA->id);

        $classField = collect($component->instance()->form->getFlatComponents())
            ->first(fn ($c) => method_exists($c, 'getName') && $c->getName() === 'class_id');

        expect($classField->getOptions())->toHaveKey($classA->id)
            ->and($classField->getOptions())->not->toHaveKey($classB->id);
    }
});

it('menolak baris siswa dari kelas lain saat import presensi, ekstrakurikuler, dan catatan wali kelas', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $admin->givePermissionTo(['import.attendance', 'import.extracurricular', 'import.homeroom-note']);
    $this->actingAs($admin);

    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $semester = Semester::factory()->create(['academic_year_id' => $year->id, 'is_active' => true]);
    $extra = Extracurricular::factory()->create();

    $classA = Classes::factory()->create(['name' => 'Kelas A']);
    $classB = Classes::factory()->create(['name' => 'Kelas B']);

    $learnerA = Learner::factory()->create(['nis' => '20001', 'nisn' => '80001', 'name' => 'Siswa A']);
    $learnerB = Learner::factory()->create(['nis' => '20002', 'nisn' => '80002', 'name' => 'Siswa B']);

    ClassLearner::factory()->create(['learner_id' => $learnerA->id, 'class_id' => $classA->id, 'academic_year_id' => $year->id]);
    ClassLearner::factory()->create(['learner_id' => $learnerB->id, 'class_id' => $classB->id, 'academic_year_id' => $year->id]);

    // 1. Presensi
    $attendanceUpload = createFakeXlsxUpload('presensi.xlsx', [
        ['nis', 'nisn', 'name', 'birth_date', 'mother_name', 'sick', 'permission', 'absent'],
        ['20001', '80001', 'Siswa A', '', '', 1, 0, 0],
        ['20002', '80002', 'Siswa B', '', '', 2, 1, 0],
    ]);

    $attComponent = Livewire::test(ImportAttendance::class)
        ->set('data.academic_year_id', $year->id)
        ->set('data.semester_id', $semester->id)
        ->set('data.class_id', $classA->id)
        ->set('data.file', $attendanceUpload)
        ->call('preview')
        ->assertSet('step', 2)
        ->call('executeImport')
        ->assertSet('step', 3);

    expect($attComponent->get('importResult')['imported'])->toBe(1)
        ->and($attComponent->get('importResult')['skipped'])->toBe(1)
        ->and($attComponent->get('importResult')['errors'][0]['errors'])->toHaveKey('class_id')
        ->and(Attendance::where('learner_id', $learnerA->id)->exists())->toBeTrue()
        ->and(Attendance::where('learner_id', $learnerB->id)->exists())->toBeFalse();

    // 2. Ekstrakurikuler
    $extraUpload = createFakeXlsxUpload('ekstrakurikuler.xlsx', [
        ['nis', 'nisn', 'name', 'birth_date', 'mother_name', 'grade', 'description'],
        ['20001', '80001', 'Siswa A', '', '', 'A', 'Aktif sekali'],
        ['20002', '80002', 'Siswa B', '', '', 'B', 'Salah kelas'],
    ]);

    $extraComponent = Livewire::test(ImportExtracurricular::class)
        ->set('data.academic_year_id', $year->id)
        ->set('data.semester_id', $semester->id)
        ->set('data.class_id', $classA->id)
        ->set('data.extracurricular_id', $extra->id)
        ->set('data.file', $extraUpload)
        ->call('preview')
        ->assertSet('step', 2)
        ->call('executeImport')
        ->assertSet('step', 3);

    expect($extraComponent->get('importResult')['imported'])->toBe(1)
        ->and($extraComponent->get('importResult')['skipped'])->toBe(1)
        ->and($extraComponent->get('importResult')['errors'][0]['errors'])->toHaveKey('class_id')
        ->and(LearnerExtracurricular::where('learner_id', $learnerA->id)->exists())->toBeTrue()
        ->and(LearnerExtracurricular::where('learner_id', $learnerB->id)->exists())->toBeFalse();

    // 3. Catatan Wali Kelas
    $noteUpload = createFakeXlsxUpload('catatan.xlsx', [
        ['nis', 'nisn', 'name', 'birth_date', 'mother_name', 'note'],
        ['20001', '80001', 'Siswa A', '', '', 'Pertahankan prestasi'],
        ['20002', '80002', 'Siswa B', '', '', 'Salah kelas'],
    ]);

    $noteComponent = Livewire::test(ImportHomeroomNote::class)
        ->set('data.academic_year_id', $year->id)
        ->set('data.semester_id', $semester->id)
        ->set('data.class_id', $classA->id)
        ->set('data.file', $noteUpload)
        ->call('preview')
        ->assertSet('step', 2)
        ->call('executeImport')
        ->assertSet('step', 3);

    expect($noteComponent->get('importResult')['imported'])->toBe(1)
        ->and($noteComponent->get('importResult')['skipped'])->toBe(1)
        ->and($noteComponent->get('importResult')['errors'][0]['errors'])->toHaveKey('class_id')
        ->and(HomeroomNote::where('learner_id', $learnerA->id)->exists())->toBeTrue()
        ->and(HomeroomNote::where('learner_id', $learnerB->id)->exists())->toBeFalse();

    // 4. Uji langsung ImportService untuk ketiga tipe dengan $classId
    $service = app(ImportService::class);
    expect($service->importAttendances([['learner_id' => $learnerB->id, 'academic_year_id' => $year->id, 'semester_id' => $semester->id, 'sick' => 1]], $classA->id)->skipped)->toBe(1)
        ->and($service->importExtracurriculars([['learner_id' => $learnerB->id, 'extracurricular_id' => $extra->id, 'academic_year_id' => $year->id, 'semester_id' => $semester->id, 'predicate' => 'A']], $classA->id)->skipped)->toBe(1)
        ->and($service->importHomeroomNotes([['learner_id' => $learnerB->id, 'academic_year_id' => $year->id, 'semester_id' => $semester->id, 'note' => 'Tes']], $classA->id)->skipped)->toBe(1);
});
