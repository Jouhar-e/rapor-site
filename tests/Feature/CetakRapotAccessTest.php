<?php

use App\Filament\Pages\CetakRapot;
use App\Models\AcademicYear;
use App\Models\ClassLearner;
use App\Models\Semester;
use App\Models\User;
use App\Services\ReportCardService;
use Database\Seeders\PermissionSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\StreamedResponse;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    Permission::findOrCreate('report.view');
    Permission::findOrCreate('learner-report.view');
});

it('memberi tutor akses cetak rapot lewat permission learner-report.view', function () {
    $role = Role::findOrCreate('tutor');
    $role->givePermissionTo('learner-report.view');

    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user);

    expect(CetakRapot::canAccess())->toBeTrue();
});

it('tetap menolak tutor tanpa permission cetak rapot', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('tutor'));

    $this->actingAs($user);

    expect(CetakRapot::canAccess())->toBeFalse();
});

it('memberi admin akses cetak rapot lewat report.view', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('admin'));
    $user->givePermissionTo('report.view');

    $this->actingAs($user);

    expect(CetakRapot::canAccess())->toBeTrue();
});

it('memilih tahun ajaran dan semester aktif saat halaman cetak dibuka', function () {
    $academicYear = AcademicYear::factory()->create([
        'is_active' => true,
        'is_archived' => false,
    ]);
    $semester = Semester::factory()->create([
        'academic_year_id' => $academicYear->id,
        'is_active' => true,
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('admin'));
    $admin->givePermissionTo('report.view');

    $this->actingAs($admin);

    Livewire::test(CetakRapot::class)
        ->assertSet('filters.academic_year_id', $academicYear->id)
        ->assertSet('filters.semester_id', $semester->id);
});

it('hanya menampilkan semester aktif pada filter cetak rapor', function () {
    $academicYear = AcademicYear::factory()->create([
        'is_active' => true,
        'is_archived' => false,
    ]);
    $activeSemester = Semester::factory()->create([
        'academic_year_id' => $academicYear->id,
        'name' => 'Semester Aktif',
        'is_active' => true,
    ]);
    Semester::factory()->create([
        'academic_year_id' => $academicYear->id,
        'name' => 'Semester Nonaktif',
        'is_active' => false,
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('admin'));
    $admin->givePermissionTo('report.view');

    $this->actingAs($admin);

    Livewire::test(CetakRapot::class)
        ->assertSet('filters.semester_id', $activeSemester->id)
        ->assertSee('Semester Aktif')
        ->assertDontSee('Semester Nonaktif');
});

it('memberikan learner-report.view kepada role tutor dari seeder', function () {
    Role::findOrCreate('admin');
    Role::findOrCreate('tutor');

    $this->seed(PermissionSeeder::class);

    expect(Role::findByName('tutor')->hasPermissionTo('learner-report.view'))->toBeTrue();
});

it('menghasilkan respons PDF inline untuk pratinjau dan attachment untuk unduhan', function (bool $preview, string $disposition) {
    $academicYear = AcademicYear::factory()->create();
    $semester = Semester::factory()->create([
        'academic_year_id' => $academicYear->id,
    ]);
    $classLearner = ClassLearner::factory()->create([
        'academic_year_id' => $academicYear->id,
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('admin'));
    $admin->givePermissionTo('report.view');

    $tempPdf = tempnam(sys_get_temp_dir(), 'rapor_');

    if ($tempPdf === false) {
        throw new RuntimeException('Tidak dapat membuat file PDF sementara untuk pengujian.');
    }

    file_put_contents($tempPdf, '%PDF-1.4');

    $reportCardService = new class($tempPdf) extends ReportCardService
    {
        public array $arguments = [];

        public function __construct(private string $tempPdf) {}

        public function generatePdf(
            int $learnerId,
            int $academicYearId,
            int $semesterId,
            array $sections = ['cover', 'identitas', 'biodata', 'nilai'],
            ?string $printDate = null,
            bool $inline = false,
        ): StreamedResponse {
            $this->arguments = [$learnerId, $academicYearId, $semesterId, $sections, $printDate, $inline];

            return $this->streamPdfFile($this->tempPdf, 'rapor.pdf', $inline);
        }
    };

    app()->instance(ReportCardService::class, $reportCardService);

    $parameters = [
        'classLearner' => $classLearner->getKey(),
        'academic_year_id' => $academicYear->id,
        'semester_id' => $semester->id,
        'sections' => ['cover'],
        'print_date' => '2026-12-11',
    ];

    if ($preview) {
        $parameters['preview'] = 1;
    }

    try {
        $this->actingAs($admin)
            ->get(route('report-card.pdf', $parameters))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', $disposition.'; filename="rapor.pdf"');

        expect($reportCardService->arguments)->toBe([
            $classLearner->learner_id,
            $academicYear->id,
            $semester->id,
            ['cover'],
            '2026-12-11',
            $preview,
        ]);
    } finally {
        if (file_exists($tempPdf)) {
            unlink($tempPdf);
        }
    }
})->with([
    'inline preview' => [true, 'inline'],
    'attachment download' => [false, 'attachment'],
]);

it('menolak tutor membuka rapor dari kelas yang bukan binaannya', function () {
    $academicYear = AcademicYear::factory()->create();
    $semester = Semester::factory()->create([
        'academic_year_id' => $academicYear->id,
    ]);
    $classLearner = ClassLearner::factory()->create([
        'academic_year_id' => $academicYear->id,
    ]);

    $role = Role::findOrCreate('tutor');
    $role->givePermissionTo('learner-report.view');

    $tutor = User::factory()->create();
    $tutor->assignRole($role);

    $this->actingAs($tutor)
        ->get(route('report-card.pdf', [
            'classLearner' => $classLearner->getKey(),
            'academic_year_id' => $academicYear->id,
            'semester_id' => $semester->id,
            'sections' => ['cover'],
            'print_date' => '2026-12-11',
        ]))
        ->assertForbidden();
});

it('menonaktifkan aksi PDF sampai bagian dan tanggal cetak lengkap', function () {
    $academicYear = AcademicYear::factory()->create([
        'is_active' => true,
        'is_archived' => false,
    ]);
    $semester = Semester::factory()->create([
        'academic_year_id' => $academicYear->id,
        'is_active' => true,
    ]);
    $classLearner = ClassLearner::factory()->create([
        'academic_year_id' => $academicYear->id,
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('admin'));
    $admin->givePermissionTo('report.view');

    $this->actingAs($admin);

    $page = Livewire::test(CetakRapot::class)
        ->set('filters.sections', [])
        ->set('filters.print_date', '2026-12-11')
        ->assertActionDisabled(TestAction::make('preview')->table($classLearner))
        ->assertActionDisabled(TestAction::make('cetak')->table($classLearner))
        ->assertActionDisabled(TestAction::make('cetakTerpilih')->table()->bulk())
        ->set('filters.sections', ['cover'])
        ->set('filters.print_date', null)
        ->assertActionDisabled(TestAction::make('preview')->table($classLearner))
        ->assertActionDisabled(TestAction::make('cetak')->table($classLearner))
        ->assertActionDisabled(TestAction::make('cetakTerpilih')->table()->bulk())
        ->set('filters.print_date', '2026-12-11')
        ->assertActionEnabled(TestAction::make('preview')->table($classLearner))
        ->assertActionEnabled(TestAction::make('cetak')->table($classLearner))
        ->assertActionEnabled(TestAction::make('cetakTerpilih')->table()->bulk());

    expect($page->get('filters.sections'))->toBe(['cover'])
        ->and($page->get('filters.print_date'))->toBe('2026-12-11');
});

it('menolak request PDF jika bagian cetak atau tanggal tidak valid', function (string $invalidInput) {
    $academicYear = AcademicYear::factory()->create();
    $semester = Semester::factory()->create([
        'academic_year_id' => $academicYear->id,
    ]);
    $classLearner = ClassLearner::factory()->create([
        'academic_year_id' => $academicYear->id,
    ]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('admin'));
    $admin->givePermissionTo('report.view');

    $parameters = [
        'classLearner' => $classLearner->getKey(),
        'academic_year_id' => $academicYear->id,
        'semester_id' => $semester->id,
        'sections' => ['cover'],
        'print_date' => '2026-12-11',
    ];

    if ($invalidInput === 'missing_sections') {
        unset($parameters['sections']);
    } elseif ($invalidInput === 'empty_sections') {
        $parameters['sections'] = [];
    } elseif ($invalidInput === 'missing_print_date') {
        unset($parameters['print_date']);
    } else {
        $parameters['print_date'] = 'bukan-tanggal';
    }

    $response = $this->actingAs($admin)->get(route('report-card.pdf', $parameters));

    $response->assertRedirect();

    expect($response->headers->get('Location'))->not->toBeNull();
})->with([
    'sections are required' => 'missing_sections',
    'sections cannot be empty' => 'empty_sections',
    'print date is required' => 'missing_print_date',
    'print date must be valid' => 'invalid_print_date',
]);
