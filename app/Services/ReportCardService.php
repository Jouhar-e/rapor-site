<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassLearner;
use App\Models\Grade;
use App\Models\HomeroomNote;
use App\Models\HomeroomTeacher;
use App\Models\Learner;
use App\Models\LearnerExtracurricular;
use App\Models\SchoolProfile;
use App\Models\Semester;
use App\Models\Tutor;
use App\Support\ReferenceDataCache;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Browsershot\Browsershot;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportCardService
{
    private const MAX_CONCURRENT_RENDERERS = 4;

    private const RENDER_LOCK_SECONDS = 3600;

    private const RENDER_WAIT_SECONDS = 20;

    protected ?string $chromePath = null;

    public function __construct()
    {
        $cacheDir = getenv('USERPROFILE').'\.cache\puppeteer';
        $chromeDir = $cacheDir.'\chrome';
        if (is_dir($chromeDir)) {
            $versions = scandir($chromeDir, SCANDIR_SORT_DESCENDING);
            foreach ($versions as $version) {
                if ($version === '.' || $version === '..') {
                    continue;
                }
                $exePath = $chromeDir.'\\'.$version.'\chrome-win64\chrome.exe';
                if (file_exists($exePath)) {
                    $this->chromePath = $exePath;
                    break;
                }
            }
        }
    }

    public function getChromePath(): string
    {
        return $this->chromePath ?? '';
    }

    public function setChromePath(string $path): void
    {
        $this->chromePath = $path;
    }

    public function generatePdf(
        int $learnerId,
        int $academicYearId,
        int $semesterId,
        array $sections = ['cover', 'identitas', 'biodata', 'nilai'],
        ?string $printDate = null,
        bool $inline = false,
    ): StreamedResponse {
        $lock = $this->acquireRenderSlot();

        try {
            $data = $this->loadData($learnerId, $academicYearId, $semesterId, $printDate);
            $html = $this->renderHtml($data, $sections);

            $learner = $data['learner'];
            $filename = $this->sanitizeFilename('Rapor_'.$learner->name.'_'.$data['academicYear']->name.'.pdf');

            $tempPdf = $this->createTempPath('rapot_', '.pdf');

            try {
                $this->makeBrowsershot($html)->save($tempPdf);
            } catch (\Throwable $exception) {
                @unlink($tempPdf);
                throw $exception;
            }

            return $this->streamPdfFile($tempPdf, $filename, $inline);
        } finally {
            $lock->release();
        }
    }

    protected function streamPdfFile(string $tempPdf, string $filename, bool $inline): StreamedResponse
    {
        return response()->stream(function () use ($tempPdf): void {
            try {
                readfile($tempPdf);
            } finally {
                @unlink($tempPdf);
            }
        }, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.$filename.'"',
        ]);
    }

    protected function acquireRenderSlot(): Lock
    {
        $deadline = microtime(true) + self::RENDER_WAIT_SECONDS;

        do {
            for ($slot = 0; $slot < self::MAX_CONCURRENT_RENDERERS; $slot++) {
                $lock = Cache::lock('report-card:renderer:'.$slot, self::RENDER_LOCK_SECONDS);

                if ($lock->get()) {
                    return $lock;
                }
            }

            usleep(100_000);
        } while (microtime(true) < $deadline);

        throw new \RuntimeException('Layanan cetak rapor sedang sibuk. Silakan coba kembali beberapa saat lagi.');
    }

    public function generateZip(
        array $learnerIds,
        int $academicYearId,
        int $semesterId,
        array $sections = ['cover', 'identitas', 'biodata', 'nilai'],
        ?string $printDate = null,
    ): StreamedResponse {
        $lock = $this->acquireRenderSlot();

        try {
            $normalizedIds = array_values(array_unique(array_map('intval', $learnerIds)));
            $school = ReferenceDataCache::schoolProfile();

            if (! $school) {
                throw new \RuntimeException('Profil sekolah belum dilengkapi. Silakan isi menu Profil Sekolah sebelum mencetak rapor.');
            }
            $school = (new SchoolProfile)->newFromBuilder($school);

            $academicYear = AcademicYear::findOrFail($academicYearId);
            $semester = Semester::findOrFail($semesterId);
            $zip = new \ZipArchive;
            $tempZip = $this->createTempPath('rapot_zip_', '.zip');

            if ($zip->open($tempZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                abort(500, 'Gagal membuat file ZIP');
            }

            $tempPdfs = [];

            try {
                foreach (array_chunk($normalizedIds, 100) as $learnerBatch) {
                    $learners = Learner::with('program')
                        ->whereIn('id', $learnerBatch)
                        ->get()
                        ->keyBy('id');

                    $classLearners = ClassLearner::whereIn('learner_id', $learnerBatch)
                        ->where('academic_year_id', $academicYearId)
                        ->with(['classes.phase', 'classes.program'])
                        ->get()
                        ->keyBy('learner_id');

                    $classIds = $classLearners->pluck('class_id')->filter()->unique()->values()->all();
                    $homeroomTeachers = $classIds !== []
                        ? HomeroomTeacher::whereIn('class_id', $classIds)
                            ->where('academic_year_id', $academicYearId)
                            ->with('user')
                            ->get()
                            ->keyBy('class_id')
                        : collect();

                    $homeroomUserIds = $homeroomTeachers->pluck('user_id')->filter()->unique()->values()->all();
                    $tutorNips = $homeroomUserIds !== []
                        ? Tutor::whereIn('user_id', $homeroomUserIds)->pluck('nip', 'user_id')
                        : collect();

                    $gradesByLearner = Grade::whereIn('learner_id', $learnerBatch)
                        ->where('academic_year_id', $academicYearId)
                        ->where('semester_id', $semesterId)
                        ->with('subject.subjectGroup')
                        ->get()
                        ->groupBy('learner_id');

                    $attendancesByLearner = Attendance::select([
                        'learner_id',
                        DB::raw('SUM(sick) as total_sick'),
                        DB::raw('SUM(permission) as total_permission'),
                        DB::raw('SUM(absent) as total_absent'),
                    ])
                        ->whereIn('learner_id', $learnerBatch)
                        ->where('academic_year_id', $academicYearId)
                        ->where('semester_id', $semesterId)
                        ->groupBy('learner_id')
                        ->get()
                        ->keyBy('learner_id');

                    $extracurricularsByLearner = LearnerExtracurricular::whereIn('learner_id', $learnerBatch)
                        ->where('academic_year_id', $academicYearId)
                        ->where('semester_id', $semesterId)
                        ->with('extracurricular')
                        ->get()
                        ->groupBy('learner_id');

                    $homeroomNotesByLearner = HomeroomNote::whereIn('learner_id', $learnerBatch)
                        ->where('academic_year_id', $academicYearId)
                        ->where('semester_id', $semesterId)
                        ->get()
                        ->keyBy('learner_id');

                    foreach ($learnerBatch as $learnerId) {
                        $learner = $learners->get($learnerId);

                        if (! $learner) {
                            continue;
                        }

                        $classLearner = $classLearners->get($learnerId);
                        $class = $classLearner?->classes;
                        $homeroomTeacher = $class ? $homeroomTeachers->get($class->id) : null;
                        $homeroomTeacherNip = $homeroomTeacher?->user_id
                            ? $tutorNips->get($homeroomTeacher->user_id)
                            : null;

                        $data = $this->assembleReportData(
                            school: $school,
                            academicYear: $academicYear,
                            semester: $semester,
                            learner: $learner,
                            class: $class,
                            homeroomTeacher: $homeroomTeacher,
                            homeroomTeacherNip: $homeroomTeacherNip,
                            grades: $gradesByLearner->get($learnerId, collect()),
                            attendance: $attendancesByLearner->get($learnerId),
                            extracurriculars: $extracurricularsByLearner->get($learnerId, collect()),
                            homeroomNote: $homeroomNotesByLearner->get($learnerId),
                            printDate: $printDate,
                        );

                        $tempPdf = $this->createTempPath('rapot_', '.pdf');
                        $tempPdfs[] = $tempPdf;

                        $this->makeBrowsershot($this->renderHtml($data, $sections))->save($tempPdf);

                        $filename = $this->sanitizeFilename('Rapor_'.$learner->name.'_'.$learner->id.'.pdf');
                        $zip->addFile($tempPdf, $filename);
                    }
                }

                $zip->close();
            } catch (\Throwable $exception) {
                $zip->close();
                @unlink($tempZip);
                throw $exception;
            } finally {
                foreach ($tempPdfs as $tempPdf) {
                    @unlink($tempPdf);
                }
            }

            $zipFilename = $this->sanitizeFilename('Rapor_Batch_'.$academicYear->name.'.zip');

            return response()->stream(function () use ($tempZip): void {
                try {
                    readfile($tempZip);
                } finally {
                    @unlink($tempZip);
                }
            }, 200, [
                'Content-Type' => 'application/zip',
                'Content-Disposition' => 'attachment; filename="'.$zipFilename.'"',
            ]);
        } finally {
            $lock->release();
        }
    }

    protected function makeBrowsershot(string $html): Browsershot
    {
        $browsershot = Browsershot::html($html)
            ->format('A4')
            ->margins(15, 15, 15, 20)
            ->showBackground()
            ->waitUntilNetworkIdle()
            ->setNodeBinary(env('NODE_BINARY_PATH', 'C:\Program Files\nodejs\node.exe'))
            ->addChromiumArguments(['no-sandbox', 'disable-gpu']);

        if ($chromePath = $this->getChromePath()) {
            $browsershot->setChromePath($chromePath);
        }

        return $browsershot;
    }

    protected function createTempPath(string $prefix, string $extension): string
    {
        return sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid($prefix, true).$extension;
    }

    protected function sanitizeFilename(string $filename): string
    {
        return preg_replace('/[^\w\-\.]/', '_', $filename) ?? 'rapor.pdf';
    }

    protected function loadData(int $learnerId, int $academicYearId, int $semesterId, ?string $printDate = null): array
    {
        $school = ReferenceDataCache::schoolProfile();

        if (! $school) {
            throw new \RuntimeException('Profil sekolah belum dilengkapi. Silakan isi menu Profil Sekolah sebelum mencetak rapor.');
        }
        $school = (new SchoolProfile)->newFromBuilder($school);

        $academicYear = AcademicYear::findOrFail($academicYearId);
        $semester = Semester::findOrFail($semesterId);
        $learner = Learner::with('program')->findOrFail($learnerId);

        $classLearner = ClassLearner::where('learner_id', $learnerId)
            ->where('academic_year_id', $academicYearId)
            ->with('classes.phase', 'classes.program')
            ->first();

        $class = $classLearner?->classes;

        $homeroomTeacher = $class
            ? HomeroomTeacher::where('class_id', $class->id)
                ->where('academic_year_id', $academicYearId)
                ->with('user')
                ->first()
            : null;

        $homeroomTeacherNip = null;
        if ($homeroomTeacher?->user_id) {
            $homeroomTeacherNip = Tutor::where('user_id', $homeroomTeacher->user_id)->value('nip');
        }

        $grades = $learner->grades()
            ->where('academic_year_id', $academicYearId)
            ->where('semester_id', $semesterId)
            ->with('subject.subjectGroup')
            ->get();

        $attendance = Attendance::select([
            'learner_id',
            DB::raw('SUM(sick) as total_sick'),
            DB::raw('SUM(permission) as total_permission'),
            DB::raw('SUM(absent) as total_absent'),
        ])
            ->where('learner_id', $learnerId)
            ->where('academic_year_id', $academicYearId)
            ->where('semester_id', $semesterId)
            ->groupBy('learner_id')
            ->first();

        $extracurriculars = LearnerExtracurricular::where('learner_id', $learnerId)
            ->where('academic_year_id', $academicYearId)
            ->where('semester_id', $semesterId)
            ->with('extracurricular')
            ->get();

        $homeroomNote = HomeroomNote::where('learner_id', $learnerId)
            ->where('academic_year_id', $academicYearId)
            ->where('semester_id', $semesterId)
            ->first();

        return $this->assembleReportData(
            school: $school,
            academicYear: $academicYear,
            semester: $semester,
            learner: $learner,
            class: $class,
            homeroomTeacher: $homeroomTeacher,
            homeroomTeacherNip: $homeroomTeacherNip,
            grades: $grades,
            attendance: $attendance,
            extracurriculars: $extracurriculars,
            homeroomNote: $homeroomNote,
            printDate: $printDate,
        );
    }

    protected function assembleReportData(
        SchoolProfile $school,
        AcademicYear $academicYear,
        Semester $semester,
        Learner $learner,
        mixed $class,
        ?HomeroomTeacher $homeroomTeacher,
        ?string $homeroomTeacherNip,
        Collection $grades,
        ?Attendance $attendance,
        Collection $extracurriculars,
        ?HomeroomNote $homeroomNote,
        ?string $printDate,
    ): array {
        $phaseName = $class?->phase?->name ?? '—';
        $programName = strtoupper($learner->program?->code ?? $class?->program?->code ?? '—');
        $groupedGrades = $this->groupGradesBySubjectGroup($grades);
        $reportNumber = $learner->report_number;

        return compact(
            'school', 'academicYear', 'semester', 'learner',
            'class', 'phaseName', 'programName',
            'homeroomTeacher', 'homeroomTeacherNip', 'groupedGrades', 'attendance',
            'extracurriculars', 'homeroomNote', 'reportNumber',
            'printDate',
        );
    }

    protected function renderHtml(array $data, array $sections): string
    {
        $html = '';

        if (in_array('cover', $sections)) {
            $html .= view('pdf.rapot.cover', $data)->render();
        }

        if (in_array('identitas', $sections)) {
            $html .= view('pdf.rapot.identitas', $data)->render();
        }

        if (in_array('biodata', $sections)) {
            $html .= view('pdf.rapot.biodata', $data)->render();
        }

        if (in_array('nilai', $sections)) {
            $html .= view('pdf.rapot.nilai', $data)->render();
        }

        return $html;
    }

    protected function groupGradesBySubjectGroup(Collection $grades): array
    {
        $grouped = [];

        foreach ($grades as $grade) {
            $groupName = $grade->subject?->subjectGroup?->name ?? 'Lainnya';

            if (! isset($grouped[$groupName])) {
                $grouped[$groupName] = [];
            }

            $grouped[$groupName][] = $grade;
        }

        return $grouped;
    }
}
