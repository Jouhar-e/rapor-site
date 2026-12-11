<?php

use App\Filament\Pages\ImportGrade;
use App\Filament\Pages\ReportGrades;
use App\Filament\Resources\Grades\Pages\ManageGradePivot;
use App\Filament\Resources\Grades\Pages\ManageGrades;
use App\Filament\Widgets\AcademicTimelineWidget;
use App\Filament\Widgets\AdminStatsCardsWidget;
use App\Filament\Widgets\TutorStatsOverview;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Grade;
use App\Models\GradePredicate;
use App\Models\GradingSetting;
use App\Models\HomeroomTeacher;
use App\Models\Learner;
use App\Models\SchoolProfile;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Tutor;
use App\Models\User;
use App\Services\BackupService;
use App\Services\DashboardService;
use App\Services\GradeService;
use App\Services\ImportService;
use App\Services\ReportCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use ReflectionMethod;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin');
    Role::findOrCreate('tutor');
});

it('merender template pdf nilai tanpa crash ketika kelas kosong dan membaca admission_class/status serta logo base64', function () {
    Storage::fake('local');
    $pngData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
    Storage::disk('local')->put('school-profiles/logo.png', $pngData);

    // Pastikan cover.blade.php dapat menemukan file pada storage_path('app/private/...')
    $realPath = storage_path('app/private/test-rapot-logo.png');
    @mkdir(dirname($realPath), 0755, true);
    file_put_contents($realPath, $pngData);

    try {
        SchoolProfile::factory()->create([
            'logo' => 'test-rapot-logo.png',
        ]);
        $year = AcademicYear::factory()->create(['name' => '2025/2026', 'is_active' => true]);
        $semester = Semester::factory()->create(['academic_year_id' => $year->id]);
        $learner = Learner::factory()->create([
            'admission_class' => 'Paket B Kelas 7',
            'admission_status' => 'pindahan',
        ]);

        $service = app(ReportCardService::class);
        $loadData = new ReflectionMethod($service, 'loadData');
        $data = $loadData->invoke($service, $learner->id, $year->id, $semester->id);

        $renderHtml = new ReflectionMethod($service, 'renderHtml');
        $html = $renderHtml->invoke($service, $data, ['cover', 'biodata', 'nilai']);

        $sanitize = new ReflectionMethod($service, 'sanitizeFilename');

        expect($html)->toContain('Paket B Kelas 7')
            ->and($html)->toContain('pindahan')
            ->and($html)->toContain('data:image/')
            ->and($sanitize->invoke($service, 'Rapor_Siswa_2025/2026.pdf'))->toBe('Rapor_Siswa_2025_2026.pdf');
    } finally {
        @unlink($realPath);
    }
});

it('mememoize GradingSetting dan GradePredicate di GradeService dalam satu siklus', function () {
    GradingSetting::factory()->create([
        'task_percentage' => 25,
        'pts_percentage' => 25,
        'pas_percentage' => 25,
        'practice_percentage' => 25,
    ]);
    GradePredicate::factory()->create(['min_score' => 0, 'max_score' => 100, 'predicate' => 'A']);

    $service = app(GradeService::class);

    DB::enableQueryLog();
    DB::flushQueryLog();

    for ($i = 0; $i < 10; $i++) {
        $score = $service->calculateFinalScore(80, 80, 80, 80);
        $service->determinePredicate($score);
    }

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect(count($queries))->toBe(2);
});

it('memvalidasi integer secara tepat pada ImportService tanpa menolak string kosong learner_id', function () {
    $year = AcademicYear::factory()->create();
    $semester = Semester::factory()->create(['academic_year_id' => $year->id]);
    $subject = Subject::factory()->create();

    $service = app(ImportService::class);

    $validRow = [
        'learner_id' => '',
        'nisn' => '1234567890',
        'subject_id' => $subject->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
    ];
    expect($service->validateRow($validRow, 'grade'))->toBe([]);

    $invalidRow = [
        'learner_id' => 'bukan-angka',
        'subject_id' => $subject->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
    ];
    expect($service->validateRow($invalidRow, 'grade'))->toHaveKey('learner_id');
});

it('menangani file excel rusak secara aman dan memberi peringatan saat sesi import kosong', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $admin->givePermissionTo(Permission::findOrCreate('import.grade'));
    $this->actingAs($admin);

    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $semester = Semester::factory()->create(['academic_year_id' => $year->id, 'is_active' => true]);
    $class = Classes::factory()->create();
    $subject = Subject::factory()->create(['class_id' => $class->id]);

    $corruptFile = UploadedFile::fake()->createWithContent(
        'rusak.xlsx',
        'ini bukan isi file xlsx yang valid',
    );

    Livewire::test(ImportGrade::class)
        ->set('data.academic_year_id', $year->id)
        ->set('data.semester_id', $semester->id)
        ->set('data.class_id', $class->id)
        ->set('data.subject_id', $subject->id)
        ->set('data.file', $corruptFile)
        ->call('preview')
        ->assertHasErrors(['data.file'])
        ->call('executeImport')
        ->assertSet('step', 1);
});

it('menjalankan query timeline, statistik admin, dan tutor stats tanpa error SQL dan lebih efisien', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $year = AcademicYear::factory()->create(['is_active' => true, 'is_archived' => false]);
    $semester = Semester::factory()->create(['academic_year_id' => $year->id, 'is_active' => true]);
    $class = Classes::factory()->create();
    HomeroomTeacher::factory()->create(['user_id' => $admin->id, 'class_id' => $class->id, 'academic_year_id' => $year->id]);

    $learner = Learner::factory()->create(['status' => 'aktif']);
    ClassLearner::factory()->create(['learner_id' => $learner->id, 'class_id' => $class->id, 'academic_year_id' => $year->id]);
    Grade::factory()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
        'status' => 'published',
    ]);
    Attendance::factory()->create([
        'learner_id' => $learner->id,
        'academic_year_id' => $year->id,
        'semester_id' => $semester->id,
        'sick' => 2,
        'permission' => 1,
        'absent' => 0,
    ]);

    $timelineData = (new ReflectionMethod(AcademicTimelineWidget::class, 'getViewData'))->invoke(app(AcademicTimelineWidget::class));
    $adminCards = (new ReflectionMethod(AdminStatsCardsWidget::class, 'getViewData'))->invoke(app(AdminStatsCardsWidget::class));
    $adminStats = app(DashboardService::class)->getAdminStats();
    $tutorStats = (new ReflectionMethod(TutorStatsOverview::class, 'getStats'))->invoke(app(TutorStatsOverview::class));

    expect($timelineData['timeline'])->not->toBeEmpty()
        ->and($adminCards['cards'])->toHaveCount(4)
        ->and($adminStats['attendance']['sick'])->toBe(2)
        ->and($tutorStats)->toHaveCount(4);
});

it('memfilter kelas dengan mempertimbangkan academic_year_id dan aman saat tabel subjects kosong', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $admin->givePermissionTo(Permission::findOrCreate('report.view'));
    $this->actingAs($admin);

    $year1 = AcademicYear::factory()->create(['name' => '2024/2025', 'is_active' => false, 'is_archived' => false]);
    $year2 = AcademicYear::factory()->create(['name' => '2025/2026', 'is_active' => true, 'is_archived' => false]);
    $semester2 = Semester::factory()->create(['academic_year_id' => $year2->id, 'is_active' => true]);

    $classA = Classes::factory()->create(['name' => 'Kelas A']);
    $classB = Classes::factory()->create(['name' => 'Kelas B']);

    $learner = Learner::factory()->create(['name' => 'Siswa Pindah Kelas']);
    ClassLearner::factory()->create(['learner_id' => $learner->id, 'class_id' => $classA->id, 'academic_year_id' => $year1->id]);
    ClassLearner::factory()->create(['learner_id' => $learner->id, 'class_id' => $classB->id, 'academic_year_id' => $year2->id]);

    $subject = Subject::factory()->create(['class_id' => $classB->id]);
    Grade::factory()->create([
        'learner_id' => $learner->id,
        'subject_id' => $subject->id,
        'academic_year_id' => $year2->id,
        'semester_id' => $semester2->id,
        'final_score' => 90,
    ]);

    $manageGrades = new ManageGrades;
    $manageGrades->class_id = $classA->id;
    $manageGrades->academic_year_id = $year2->id;
    $manageGrades->semester_id = $semester2->id;
    $inputQuery = (new ReflectionMethod(ManageGrades::class, 'getInputQuery'))->invoke($manageGrades);

    expect($inputQuery->count())->toBe(0);

    // Pastikan export pivot tidak error SQL ketika tabel subjects kosong
    DB::table('grades')->delete();
    DB::table('subjects')->delete();

    $report = new ReportGrades;
    $report->filters = [];
    ob_start();
    $report->exportExcel()->sendContent();
    $reportBytes = ob_get_clean();

    $pivot = new ManageGradePivot;
    $pivot->subjects = collect();
    ob_start();
    $pivot->exportPivot()->sendContent();
    $pivotBytes = ob_get_clean();

    expect(strlen((string) $reportBytes))->toBeGreaterThan(0)
        ->and(strlen((string) $pivotBytes))->toBeGreaterThan(0);
});

it('melakukan dump backup database secara aman dengan PDO quote dan chunking', function () {
    Storage::fake('local');
    Tutor::factory()->create(['name' => "Tutor O'Reilly \\ Test"]);

    $path = app(BackupService::class)->backupDatabase();
    $sql = file_get_contents($path);

    expect($sql)->toContain('INSERT INTO `tutors`')
        ->and($sql)->toContain("O''Reilly");
});
