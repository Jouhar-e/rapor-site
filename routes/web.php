<?php

use App\Models\ClassLearner;
use App\Models\HomeroomTeacher;
use App\Models\ImportHistory;
use App\Models\Semester;
use App\Services\ExcelService;
use App\Services\ReportCardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

$authorizeClassTemplate = function (?int $classId, string $permission): void {
    $user = auth()->user();

    abort_unless($user && $user->can($permission), 403);

    if ($classId !== null && ! $user->hasRole('admin')) {
        $isHomeroom = HomeroomTeacher::where('user_id', $user->id)
            ->where('class_id', $classId)
            ->exists();

        abort_unless($isHomeroom, 403);
    }
};

Route::get('/grade/template/{class?}', function ($class = null) use ($authorizeClassTemplate) {
    $classId = $class ? (int) $class : null;
    $authorizeClassTemplate($classId, 'import.grade');

    return app(ExcelService::class)->downloadGradeTemplate($classId);
})->middleware(['web', 'auth'])->name('grade.template');

Route::get('/attendance/template/{class?}', function ($class = null) use ($authorizeClassTemplate) {
    $classId = $class ? (int) $class : null;
    $authorizeClassTemplate($classId, 'import.attendance');

    return app(ExcelService::class)->downloadAttendanceTemplate($classId);
})->middleware(['web', 'auth'])->name('attendance.template');

Route::get('/homeroom-note/template/{class?}', function ($class = null) use ($authorizeClassTemplate) {
    $classId = $class ? (int) $class : null;
    $authorizeClassTemplate($classId, 'import.homeroom-note');

    return app(ExcelService::class)->downloadHomeroomNoteTemplate($classId);
})->middleware(['web', 'auth'])->name('homeroom-note.template');

Route::get('/extracurricular/template/{class?}', function ($class = null) use ($authorizeClassTemplate) {
    $classId = $class ? (int) $class : null;
    $authorizeClassTemplate($classId, 'import.extracurricular');

    return app(ExcelService::class)->downloadExtracurricularTemplate($classId);
})->middleware(['web', 'auth'])->name('extracurricular.template');

Route::get('/import/{importHistory}/errors', function (ImportHistory $importHistory) {
    $permission = match ($importHistory->type) {
        'tutor' => 'import.tutor',
        'learner' => 'import.learner',
        'grade' => 'import.grade',
        'attendance' => 'import.attendance',
        'homeroom-note' => 'import.homeroom-note',
        'extracurricular' => 'import.extracurricular',
        'subject' => 'import.subject',
        default => null,
    };

    abort_if($permission === null || ! auth()->user()->can($permission), 403);

    return app(ExcelService::class)->downloadImportErrors(
        $importHistory->errors ?? [],
        'error-import-'.$importHistory->id,
    );
})->middleware(['web', 'auth'])->name('import.errors');

Route::get('/rapor/pdf/{classLearner}', function (Request $request, ClassLearner $classLearner) {
    $user = $request->user();

    abort_unless($user->can('report.view') || $user->can('learner-report.view'), 403);

    $validated = $request->validate([
        'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        'semester_id' => ['required', 'integer', 'exists:semesters,id'],
        'sections' => ['required', 'array', 'min:1'],
        'sections.*' => ['required', 'string', 'in:cover,identitas,biodata,nilai'],
        'print_date' => ['required', 'date'],
    ]);

    $academicYearId = (int) $validated['academic_year_id'];
    $semesterId = (int) $validated['semester_id'];

    abort_unless((int) $classLearner->academic_year_id === $academicYearId, 404);
    abort_unless(
        Semester::query()
            ->whereKey($semesterId)
            ->where('academic_year_id', $academicYearId)
            ->exists(),
        404,
    );

    if (! $user->hasRole('admin')) {
        abort_unless(
            HomeroomTeacher::query()
                ->where('user_id', $user->id)
                ->where('class_id', $classLearner->class_id)
                ->exists(),
            403,
        );
    }

    return app(ReportCardService::class)->generatePdf(
        $classLearner->learner_id,
        $academicYearId,
        $semesterId,
        $validated['sections'],
        $validated['print_date'],
        $request->boolean('preview'),
    );
})->middleware(['web', 'auth'])->name('report-card.pdf');
