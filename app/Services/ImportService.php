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
use App\Models\Subject;
use App\Models\SubjectGroup;
use App\Models\Tutor;
use App\Models\User;
use App\Observers\AuditLogObserver;
use App\Services\DTOs\ImportResult;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ImportService
{
    public const MODE_SKIP = 'skip';

    public const MODE_UPDATE = 'update';

    public function __construct(
        protected Tutor $tutor,
        protected Learner $learner,
        protected Grade $grade,
    ) {}

    /**
     * Cari siswa dengan prioritas NISN, lalu NIS, lalu nama + tanggal lahir.
     * Nama ibu hanya memecah hasil jika nama dan tanggal lahir cocok dengan lebih dari satu siswa.
     *
     * @param  array<string, mixed>  $row
     * @return array{learner: ?Learner, error: ?string, method: ?string}
     */
    public function identifyLearner(array $row): array
    {
        $method = $this->identityMethod($row);
        $matches = [];

        $nisn = $this->normalizeIdentifier($row['nisn'] ?? null);
        if ($nisn !== null) {
            $found = Learner::query()->where('nisn', $nisn)->limit(2)->get();

            if ($found->count() > 1) {
                return ['learner' => null, 'error' => "NISN '{$nisn}' cocok dengan lebih dari satu siswa.", 'method' => $method];
            }

            if ($learner = $found->first()) {
                $matches[] = $learner;
            }
        }

        $nis = $this->normalizeIdentifier($row['nis'] ?? null);
        if ($nis !== null) {
            $found = Learner::query()->where('nis', $nis)->limit(2)->get();

            if ($found->count() > 1) {
                return ['learner' => null, 'error' => "NIS '{$nis}' cocok dengan lebih dari satu siswa.", 'method' => $method];
            }

            if ($learner = $found->first()) {
                $matches[] = $learner;
            }
        }

        $name = $this->normalizeText($row['name'] ?? null);
        $birthDate = $this->normalizeDate($row['birth_date'] ?? null);

        if ($name !== null && $birthDate !== null) {
            $byName = Learner::query()
                ->whereDate('birth_date', $birthDate)
                ->get()
                ->filter(fn (Learner $learner): bool => $this->normalizeText($learner->name) === $name)
                ->values();

            if ($byName->count() > 1) {
                $motherName = $this->normalizeText($row['mother_name'] ?? null);
                $narrowed = $motherName === null
                    ? $byName
                    : $byName->filter(fn (Learner $learner): bool => $this->normalizeText($learner->mother_name) === $motherName)->values();

                if ($narrowed->count() !== 1) {
                    return [
                        'learner' => null,
                        'error' => 'Nama + tanggal lahir cocok dengan lebih dari satu siswa. Nama ibu tidak cukup untuk membedakannya.',
                        'method' => $method,
                    ];
                }

                $byName = $narrowed;
            }

            if ($learner = $byName->first()) {
                $matches[] = $learner;
            }
        }

        $learners = collect($matches)->keyBy('id');

        if ($learners->count() > 1) {
            return [
                'learner' => null,
                'error' => 'Identitas bertentangan: NISN, NIS, dan nama + tanggal lahir mengarah ke siswa yang berbeda.',
                'method' => $method,
            ];
        }

        return ['learner' => $learners->first(), 'error' => null, 'method' => $method];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{method: string, nisn: string|null, nis: string|null, name: string|null, birth_date: string|null, mother_name: string|null}
     */
    public function identityContext(array $row): array
    {
        return [
            'method' => $this->identityMethod($row),
            'nisn' => $this->normalizeIdentifier($row['nisn'] ?? null),
            'nis' => $this->normalizeIdentifier($row['nis'] ?? null),
            'name' => $this->normalizeText($row['name'] ?? null),
            'birth_date' => $this->normalizeDate($row['birth_date'] ?? null),
            'mother_name' => $this->normalizeText($row['mother_name'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{learner: ?Learner, error: ?string, method: string}
     */
    public function resolveTransactionLearner(array $row): array
    {
        if (filled($row['learner_id'] ?? null)) {
            return ['learner' => null, 'error' => null, 'method' => 'learner_id'];
        }

        return $this->identifyLearner($row);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public function hasValidIdentity(array $row): bool
    {
        return $this->normalizeIdentifier($row['nisn'] ?? null) !== null
            || $this->normalizeIdentifier($row['nis'] ?? null) !== null
            || ($this->normalizeText($row['name'] ?? null) !== null
                && $this->normalizeDate($row['birth_date'] ?? null) !== null);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function identityMethod(array $row): string
    {
        $parts = [];

        if ($this->normalizeIdentifier($row['nisn'] ?? null) !== null) {
            $parts[] = 'NISN';
        }

        if ($this->normalizeIdentifier($row['nis'] ?? null) !== null) {
            $parts[] = 'NIS';
        }

        if ($this->normalizeText($row['name'] ?? null) !== null
            && $this->normalizeDate($row['birth_date'] ?? null) !== null) {
            $parts[] = 'nama + tanggal lahir';
        }

        return implode(' → ', $parts) ?: '-';
    }

    protected function normalizeText(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $normalized = preg_replace('/\s+/', ' ', trim(mb_strtolower((string) $value)));

        if (! is_string($normalized) || $normalized === '' || $normalized === '-') {
            return null;
        }

        return $normalized;
    }

    protected function normalizeIdentifier(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $normalized = trim((string) $value);

        if ($normalized === '' || $normalized === '-') {
            return null;
        }

        return $normalized;
    }

    protected function normalizeDate(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance(\DateTimeImmutable::createFromInterface($value))->format('Y-m-d');
        }

        if (is_string($value)) {
            $value = trim($value);
        }

        if ($value === null || $value === '' || $value === '-') {
            return null;
        }

        if (is_numeric($value)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        $string = (string) $value;
        $format = match (true) {
            (bool) preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $string) => 'j/n/Y',
            (bool) preg_match('/^\d{1,2}-\d{1,2}-\d{4}$/', $string) => 'j-n-Y',
            (bool) preg_match('/^\d{4}-\d{1,2}-\d{1,2}$/', $string) => 'Y-n-j',
            default => null,
        };

        if ($format === null) {
            return null;
        }

        $parsed = Carbon::createFromFormat('!'.$format, $string);

        if (! $parsed instanceof Carbon) {
            return null;
        }

        $errors = Carbon::getLastErrors();

        if (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0)) {
            return null;
        }

        return $parsed->format('Y-m-d');
    }

    protected function isBlankImportValue(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (! is_string($value)) {
            return false;
        }

        $trimmed = trim($value);

        return $trimmed === '' || $trimmed === '-';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function omitBlankUpdateValues(array $data): array
    {
        foreach ($data as $field => $value) {
            if ($this->isBlankImportValue($value)) {
                unset($data[$field]);
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function nullBlankLearnerAttributes(array $data): array
    {
        foreach ([
            'nis', 'nisn', 'birth_place', 'birth_date', 'address', 'religion',
            'child_order', 'phone', 'admission_date', 'admission_class',
            'admission_status', 'father_name', 'father_job', 'mother_name',
            'mother_job', 'guardian_name', 'guardian_job', 'report_number',
        ] as $field) {
            if (array_key_exists($field, $data) && $this->isBlankImportValue($data[$field])) {
                $data[$field] = null;
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function conflictingIdentifierMessage(Learner $learner, array $data): ?string
    {
        foreach (['nis' => 'NIS', 'nisn' => 'NISN'] as $field => $label) {
            $value = $data[$field] ?? null;

            if (! is_string($value) || $value === '') {
                continue;
            }

            $taken = Learner::query()
                ->where($field, $value)
                ->whereKeyNot($learner->id)
                ->exists();

            if ($taken) {
                return "{$label} '{$value}' sudah dipakai siswa lain.";
            }
        }

        return null;
    }

    private function notifyAdmins(string $type, int $imported, int $updated, int $skipped = 0): void
    {
        $admins = User::role('admin')->get();
        $message = "Import {$type} selesai: {$imported} baru, {$updated} diperbarui";

        if ($skipped > 0) {
            $message .= ", {$skipped} dilewati";
        }

        $message .= '.';

        foreach ($admins as $admin) {
            app(NotificationService::class)->createNotification(
                'info',
                $admin,
                ['message' => $message],
            );
        }
    }

    public function importTutors(array $data): ImportResult
    {
        return AuditLogObserver::withoutLogging(fn (): ImportResult => $this->importTutorsWithoutAudit($data));
    }

    protected function importTutorsWithoutAudit(array $data): ImportResult
    {
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($data as $index => $row) {
            $rowErrors = $this->validateRow($row, 'tutor');

            if (! empty($rowErrors)) {
                $skipped++;
                $errors[] = ['row' => $index + 1, 'errors' => $rowErrors];

                continue;
            }

            $nip = filled($row['nip'] ?? null) ? trim((string) $row['nip']) : null;

            $tutor = $this->tutor
                ->where('email', $row['email'])
                ->first();

            DB::transaction(function () use ($row, $nip, $tutor, &$imported, &$updated): void {
                if ($tutor) {
                    $updateData = collect($row)->except('password')->toArray();

                    if ($nip !== null) {
                        $updateData['nip'] = $nip;
                    } else {
                        unset($updateData['nip']);
                    }

                    $updateData['birth_date'] = ! empty($updateData['birth_date']) ? $updateData['birth_date'] : null;
                    $tutor->update($updateData);
                    $tutor->user?->update([
                        'name' => $row['name'],
                        'email' => $row['email'],
                    ]);
                    $updated++;

                    return;
                }

                $password = filled($row['password'] ?? null) ? (string) $row['password'] : Str::random(16);

                $user = User::firstOrCreate(
                    ['email' => $row['email']],
                    [
                        'name' => $row['name'],
                        'password' => Hash::make($password),
                    ],
                );

                if (! $user->hasRole('tutor')) {
                    $user->assignRole('tutor');
                }

                $this->tutor->create([
                    'user_id' => $user->id,
                    'nip' => $nip,
                    'name' => $row['name'],
                    'gender' => $row['gender'] ?? 'L',
                    'birth_place' => $row['birth_place'] ?? '',
                    'birth_date' => ! empty($row['birth_date']) ? $row['birth_date'] : null,
                    'address' => $row['address'] ?? '',
                    'phone' => $row['phone'] ?? '',
                    'email' => $row['email'],
                    'is_active' => $row['is_active'] ?? true,
                ]);
                $imported++;
            });
        }

        app(AuditService::class)->logImport('tutor', $imported, $updated, $skipped, $errors);
        $this->notifyAdmins('tutor', $imported, $updated);

        return new ImportResult(
            success: empty($errors),
            imported: $imported,
            updated: $updated,
            skipped: $skipped,
            errors: $errors,
        );
    }

    public function importLearners(array $data, string $mode = self::MODE_SKIP): ImportResult
    {
        return AuditLogObserver::withoutLogging(fn (): ImportResult => $this->importLearnersWithoutAudit($data, $mode));
    }

    protected function importLearnersWithoutAudit(array $data, string $mode = self::MODE_SKIP): ImportResult
    {
        $mode = in_array($mode, [self::MODE_SKIP, self::MODE_UPDATE], true) ? $mode : self::MODE_SKIP;
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        $activeAcademicYear = AcademicYear::where('is_active', true)->first();
        $preloadedExists = $this->preloadValidReferenceIds($data, 'learner');

        foreach ($data as $index => $row) {
            $row['nis'] = $this->normalizeIdentifier($row['nis'] ?? null);
            $row['nisn'] = $this->normalizeIdentifier($row['nisn'] ?? null);

            foreach (['birth_date', 'admission_date'] as $dateField) {
                if (array_key_exists($dateField, $row)) {
                    $row[$dateField] = $this->normalizeDate($row[$dateField]);
                }
            }

            if (array_key_exists('child_order', $row) && $this->isBlankImportValue($row['child_order'])) {
                $row['child_order'] = null;
            }

            $rowErrors = $this->validateRow($row, 'learner', $preloadedExists);

            if (! empty($rowErrors)) {
                $skipped++;
                $errors[] = ['row' => $index + 1, 'errors' => $rowErrors, 'context' => $this->identityContext($row)];

                continue;
            }

            $identity = $this->identifyLearner($row);

            if ($identity['error']) {
                $skipped++;
                $errors[] = [
                    'row' => $index + 1,
                    'errors' => ['identity' => [$identity['error']]],
                    'context' => $this->identityContext($row),
                ];

                continue;
            }

            $learnerData = $row;
            $learner = $identity['learner'];

            if ($learner) {
                if ($mode === self::MODE_SKIP) {
                    $skipped++;

                    continue;
                }

                $learnerData = $this->omitBlankUpdateValues($learnerData);
                $identifierConflict = $this->conflictingIdentifierMessage($learner, $learnerData);

                if ($identifierConflict !== null) {
                    $skipped++;
                    $errors[] = [
                        'row' => $index + 1,
                        'errors' => ['identity' => [$identifierConflict]],
                        'context' => $this->identityContext($row),
                    ];

                    continue;
                }

                $learner->update($learnerData);
                $updated++;
            } else {
                $learner = $this->learner->create($this->nullBlankLearnerAttributes($learnerData));
                $imported++;
            }

        }

        app(AuditService::class)->logImport('learner', $imported, $updated, $skipped, $errors, $mode);
        $this->notifyAdmins('warga belajar', $imported, $updated, $skipped);

        return new ImportResult(
            success: empty($errors),
            imported: $imported,
            updated: $updated,
            skipped: $skipped,
            errors: $errors,
        );
    }

    public function importGrades(array $data, ?int $classId = null): ImportResult
    {
        return AuditLogObserver::withoutLogging(fn (): ImportResult => $this->importGradesWithoutAudit($data, $classId));
    }

    protected function importGradesWithoutAudit(array $data, ?int $classId = null): ImportResult
    {
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        $gradeService = app(GradeService::class);
        $preloadedExists = $this->preloadValidReferenceIds($data, 'grade');
        $tutorScope = $this->prepareTutorImportScope($data, includeSubjects: true);
        $targetClassScope = $this->prepareTargetClassScope($data, $classId);

        foreach ($data as $index => $row) {
            $identity = $this->resolveTransactionLearner($row);
            $row['learner_id'] ??= $identity['learner']?->id;

            if ($identity['learner']) {
                $preloadedExists['learners']['id'][(string) $identity['learner']->id] = true;
            }

            $rowErrors = $this->validateRow($row, 'grade', $preloadedExists);

            if ($identity['error']) {
                $rowErrors['identity'][] = $identity['error'];
            } elseif (! $identity['learner'] && empty($row['learner_id'])) {
                $rowErrors['identity'][] = 'Peserta didik tidak ditemukan dari NISN, NIS, atau nama + tanggal lahir.';
            }

            $rowErrors = $this->appendTutorScopeErrors($row, $tutorScope, $rowErrors, requireSubjectMatch: true);
            $rowErrors = $this->appendTargetClassScopeErrors($row, $classId, $targetClassScope, $rowErrors);

            if (! empty($rowErrors)) {
                $skipped++;
                $errors[] = ['row' => $index + 1, 'errors' => $rowErrors, 'context' => $this->identityContext($row)];

                continue;
            }

            $taskScore = ($row['task_score'] ?? null) === '' || ($row['task_score'] ?? null) === null ? 0 : $row['task_score'];
            $ptsScore = ($row['pts_score'] ?? null) === '' || ($row['pts_score'] ?? null) === null ? 0 : $row['pts_score'];
            $pasScore = ($row['pas_score'] ?? null) === '' || ($row['pas_score'] ?? null) === null ? 0 : $row['pas_score'];
            $practiceScore = ($row['practice_score'] ?? null) === '' || ($row['practice_score'] ?? null) === null ? 0 : $row['practice_score'];

            $finalScore = $gradeService->calculateFinalScore(
                (float) $taskScore,
                (float) $ptsScore,
                (float) $pasScore,
                (float) $practiceScore,
            );
            $predicate = $gradeService->determinePredicate($finalScore);

            $grade = $this->grade
                ->where('learner_id', $row['learner_id'])
                ->where('subject_id', $row['subject_id'])
                ->where('academic_year_id', $row['academic_year_id'])
                ->where('semester_id', $row['semester_id'])
                ->first();

            if ($grade && $grade->status === 'locked') {
                $skipped++;
                $errors[] = [
                    'row' => $index + 1,
                    'errors' => ['status' => ['Nilai sudah terkunci (locked) dan tidak dapat diperbarui.']],
                    'context' => $this->identityContext($row),
                ];

                continue;
            }

            if ($grade) {
                $updateData = [
                    'task_score' => $taskScore,
                    'pts_score' => $ptsScore,
                    'pas_score' => $pasScore,
                    'practice_score' => $practiceScore,
                    'final_score' => $finalScore,
                    'predicate' => $predicate,
                    'status' => 'published',
                ];

                if (isset($row['competency_description'])) {
                    $updateData['competency_description'] = $row['competency_description'];
                }

                $grade->update($updateData);
                $updated++;
            } else {
                $createData = array_merge($row, [
                    'task_score' => $taskScore,
                    'pts_score' => $ptsScore,
                    'pas_score' => $pasScore,
                    'practice_score' => $practiceScore,
                    'final_score' => $finalScore,
                    'predicate' => $predicate,
                    'status' => 'published',
                ]);
                unset($createData['class_id']);

                $this->grade->create($createData);
                $imported++;
            }
        }

        app(AuditService::class)->logImport('grade', $imported, $updated, $skipped, $errors);
        $this->notifyAdmins('nilai', $imported, $updated);

        return new ImportResult(
            success: empty($errors),
            imported: $imported,
            updated: $updated,
            skipped: $skipped,
            errors: $errors,
        );
    }

    public function importAttendances(array $data, ?int $classId = null): ImportResult
    {
        return AuditLogObserver::withoutLogging(fn (): ImportResult => $this->importAttendancesWithoutAudit($data, $classId));
    }

    protected function importAttendancesWithoutAudit(array $data, ?int $classId = null): ImportResult
    {
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        $preloadedExists = $this->preloadValidReferenceIds($data, 'attendance');
        $tutorScope = $this->prepareTutorImportScope($data);
        $targetClassScope = $this->prepareTargetClassScope($data, $classId);

        foreach ($data as $index => $row) {
            $identity = $this->resolveTransactionLearner($row);
            $row['learner_id'] ??= $identity['learner']?->id;

            if ($identity['learner']) {
                $preloadedExists['learners']['id'][(string) $identity['learner']->id] = true;
            }

            $rowErrors = $this->validateRow($row, 'attendance', $preloadedExists);

            if ($identity['error']) {
                $rowErrors['identity'][] = $identity['error'];
            } elseif (! $identity['learner'] && empty($row['learner_id'])) {
                $rowErrors['identity'][] = 'Peserta didik tidak ditemukan dari NISN, NIS, atau nama + tanggal lahir.';
            }

            $rowErrors = $this->appendTutorScopeErrors($row, $tutorScope, $rowErrors);
            $rowErrors = $this->appendTargetClassScopeErrors($row, $classId, $targetClassScope, $rowErrors);

            if (! empty($rowErrors)) {
                $skipped++;
                $errors[] = ['row' => $index + 1, 'errors' => $rowErrors, 'context' => $this->identityContext($row)];

                continue;
            }

            $toInt = fn ($v) => $v === '' || $v === null ? 0 : (int) $v;

            $exists = Attendance::where('learner_id', $row['learner_id'])
                ->where('academic_year_id', $row['academic_year_id'])
                ->where('semester_id', $row['semester_id'])
                ->exists();

            Attendance::updateOrCreate(
                [
                    'learner_id' => $row['learner_id'],
                    'academic_year_id' => $row['academic_year_id'],
                    'semester_id' => $row['semester_id'],
                ],
                [
                    'sick' => $toInt($row['sick'] ?? 0),
                    'permission' => $toInt($row['permission'] ?? 0),
                    'absent' => $toInt($row['absent'] ?? 0),
                ],
            );

            if ($exists) {
                $updated++;
            } else {
                $imported++;
            }
        }

        app(AuditService::class)->logImport('attendance', $imported, $updated, $skipped, $errors);
        $this->notifyAdmins('presensi', $imported, $updated);

        return new ImportResult(
            success: empty($errors),
            imported: $imported,
            updated: $updated,
            skipped: $skipped,
            errors: $errors,
        );
    }

    public function importHomeroomNotes(array $data, ?int $classId = null): ImportResult
    {
        return AuditLogObserver::withoutLogging(fn (): ImportResult => $this->importHomeroomNotesWithoutAudit($data, $classId));
    }

    protected function importHomeroomNotesWithoutAudit(array $data, ?int $classId = null): ImportResult
    {
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        $preloadedExists = $this->preloadValidReferenceIds($data, 'homeroom-note');
        $tutorScope = $this->prepareTutorImportScope($data);
        $targetClassScope = $this->prepareTargetClassScope($data, $classId);

        foreach ($data as $index => $row) {
            $identity = $this->resolveTransactionLearner($row);
            $row['learner_id'] ??= $identity['learner']?->id;

            if ($identity['learner']) {
                $preloadedExists['learners']['id'][(string) $identity['learner']->id] = true;
            }

            $rowErrors = $this->validateRow($row, 'homeroom-note', $preloadedExists);

            if ($identity['error']) {
                $rowErrors['identity'][] = $identity['error'];
            } elseif (! $identity['learner'] && empty($row['learner_id'])) {
                $rowErrors['identity'][] = 'Peserta didik tidak ditemukan dari NISN, NIS, atau nama + tanggal lahir.';
            }

            $rowErrors = $this->appendTutorScopeErrors($row, $tutorScope, $rowErrors);
            $rowErrors = $this->appendTargetClassScopeErrors($row, $classId, $targetClassScope, $rowErrors);

            if (! empty($rowErrors)) {
                $skipped++;
                $errors[] = ['row' => $index + 1, 'errors' => $rowErrors, 'context' => $this->identityContext($row)];

                continue;
            }

            $exists = HomeroomNote::where('learner_id', $row['learner_id'])
                ->where('academic_year_id', $row['academic_year_id'])
                ->where('semester_id', $row['semester_id'])
                ->exists();

            HomeroomNote::updateOrCreate(
                [
                    'learner_id' => $row['learner_id'],
                    'academic_year_id' => $row['academic_year_id'],
                    'semester_id' => $row['semester_id'],
                ],
                [
                    'note' => $row['note'] ?? '',
                ],
            );

            if ($exists) {
                $updated++;
            } else {
                $imported++;
            }
        }

        app(AuditService::class)->logImport('homeroom-note', $imported, $updated, $skipped, $errors);
        $this->notifyAdmins('catatan wali kelas', $imported, $updated);

        return new ImportResult(
            success: empty($errors),
            imported: $imported,
            updated: $updated,
            skipped: $skipped,
            errors: $errors,
        );
    }

    public function importExtracurriculars(array $data, ?int $classId = null): ImportResult
    {
        return AuditLogObserver::withoutLogging(fn (): ImportResult => $this->importExtracurricularsWithoutAudit($data, $classId));
    }

    protected function importExtracurricularsWithoutAudit(array $data, ?int $classId = null): ImportResult
    {
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        $preloadedExists = $this->preloadValidReferenceIds($data, 'extracurricular');
        $tutorScope = $this->prepareTutorImportScope($data);
        $targetClassScope = $this->prepareTargetClassScope($data, $classId);

        foreach ($data as $index => $row) {
            $identity = $this->resolveTransactionLearner($row);
            $row['learner_id'] ??= $identity['learner']?->id;

            if ($identity['learner']) {
                $preloadedExists['learners']['id'][(string) $identity['learner']->id] = true;
            }

            $rowErrors = $this->validateRow($row, 'extracurricular', $preloadedExists);

            if ($identity['error']) {
                $rowErrors['identity'][] = $identity['error'];
            } elseif (! $identity['learner'] && empty($row['learner_id'])) {
                $rowErrors['identity'][] = 'Peserta didik tidak ditemukan dari NISN, NIS, atau nama + tanggal lahir.';
            }

            $rowErrors = $this->appendTutorScopeErrors($row, $tutorScope, $rowErrors);
            $rowErrors = $this->appendTargetClassScopeErrors($row, $classId, $targetClassScope, $rowErrors);

            $predicate = $row['predicate'] ?? $row['grade'] ?? '';

            if (empty(trim((string) $predicate))) {
                $rowErrors['predicate'][] = 'Predikat ekstrakurikuler wajib diisi.';
            }

            if (! empty($rowErrors)) {
                $skipped++;
                $errors[] = ['row' => $index + 1, 'errors' => $rowErrors, 'context' => $this->identityContext($row)];

                continue;
            }

            $exists = LearnerExtracurricular::where('learner_id', $row['learner_id'])
                ->where('extracurricular_id', $row['extracurricular_id'])
                ->where('academic_year_id', $row['academic_year_id'])
                ->where('semester_id', $row['semester_id'])
                ->exists();

            LearnerExtracurricular::updateOrCreate(
                [
                    'learner_id' => $row['learner_id'],
                    'extracurricular_id' => $row['extracurricular_id'],
                    'academic_year_id' => $row['academic_year_id'],
                    'semester_id' => $row['semester_id'],
                ],
                [
                    'predicate' => $predicate,
                    'description' => $row['description'] ?? $row['notes'] ?? '',
                ],
            );

            if ($exists) {
                $updated++;
            } else {
                $imported++;
            }
        }

        app(AuditService::class)->logImport('extracurricular', $imported, $updated, $skipped, $errors);
        $this->notifyAdmins('ekstrakurikuler', $imported, $updated);

        return new ImportResult(
            success: empty($errors),
            imported: $imported,
            updated: $updated,
            skipped: $skipped,
            errors: $errors,
        );
    }

    public function importSubjects(array $data): ImportResult
    {
        return AuditLogObserver::withoutLogging(fn (): ImportResult => $this->importSubjectsWithoutAudit($data));
    }

    protected function importSubjectsWithoutAudit(array $data): ImportResult
    {
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        $subjectGroups = SubjectGroup::pluck('id', 'name');
        $classIds = collect($data)->pluck('class_id')->filter()->unique()->values()->all();
        $existingSubjects = $classIds !== []
            ? Subject::whereIn('class_id', $classIds)->get()
            : Subject::whereNull('class_id')->get();
        $subjectsByClassAndName = $existingSubjects->groupBy('class_id')->map(fn ($items) => $items->keyBy('name'));
        $subjectsByClassAndCode = $existingSubjects->groupBy('class_id')->map(fn ($items) => $items->keyBy('code'));
        $usedCodes = Subject::pluck('code')->flip()->all();

        foreach ($data as $index => $row) {
            $rowErrors = $this->validateRow($row, 'subject');

            if (! empty($rowErrors)) {
                $skipped++;
                $errors[] = ['row' => $index + 1, 'errors' => $rowErrors];

                continue;
            }

            $subjectGroupId = null;
            $subjectGroupName = $row['subject_group_name'] ?? '';
            if (! empty($subjectGroupName)) {
                $subjectGroupId = $subjectGroups[$subjectGroupName] ?? null;
                if (! $subjectGroupId) {
                    $errors[] = ['row' => $index + 1, 'errors' => ['subject_group' => ["Kelompok '{$subjectGroupName}' tidak ditemukan."]]];
                    $skipped++;

                    continue;
                }
            }

            $classId = $row['class_id'] ?? null;
            $classKey = $classId ?? '';

            $subject = $subjectsByClassAndName->get($classKey)?->get($row['name'])
                ?? $subjectsByClassAndCode->get($classKey)?->get($row['code']);

            if (! $subject && isset($usedCodes[$row['code']])) {
                $errors[] = ['row' => $index + 1, 'errors' => ['code' => ["Kode '{$row['code']}' sudah digunakan kelas lain."]]];
                $skipped++;

                continue;
            }

            if ($subject) {
                $subject->update([
                    'name' => $row['name'],
                    'subject_group_id' => $subjectGroupId ?? $subject->subject_group_id,
                    'description' => $row['description'] ?? $subject->description,
                    'is_active' => $row['is_active'] ?? $subject->is_active,
                ]);
                $updated++;
            } else {
                $created = Subject::create([
                    'code' => $row['code'],
                    'name' => $row['name'],
                    'class_id' => $classId,
                    'subject_group_id' => $subjectGroupId,
                    'description' => $row['description'] ?? '',
                    'is_active' => $row['is_active'] ?? true,
                ]);
                $usedCodes[$created->code] = true;
                $imported++;
            }
        }

        app(AuditService::class)->logImport('subject', $imported, $updated, $skipped, $errors);
        $this->notifyAdmins('mata pelajaran', $imported, $updated);

        return new ImportResult(
            success: empty($errors),
            imported: $imported,
            updated: $updated,
            skipped: $skipped,
            errors: $errors,
        );
    }

    /**
     * Siapkan peta penempatan kelas binaan tutor dan map class_id mata pelajaran.
     *
     * @param  array<int, array<string, mixed>>  $data
     * @return array{placementMap: array<string, int>, subjectClassMap: array<int, int|null>}|null
     */
    protected function prepareTutorImportScope(array $data, bool $includeSubjects = false): ?array
    {
        $user = Auth::user();

        if (! $user || $user->hasRole('admin')) {
            return null;
        }

        $homeroomClassIds = HomeroomTeacher::where('user_id', $user->id)
            ->pluck('class_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $placementMap = [];

        if ($homeroomClassIds !== []) {
            $yearIds = collect($data)
                ->pluck('academic_year_id')
                ->filter(fn ($v): bool => filled($v) && filter_var($v, FILTER_VALIDATE_INT) !== false)
                ->map(fn ($v): int => (int) $v)
                ->unique()
                ->values()
                ->all();

            $placements = ClassLearner::query()
                ->whereIn('class_id', $homeroomClassIds)
                ->when($yearIds !== [], fn ($q) => $q->whereIn('academic_year_id', $yearIds))
                ->get(['learner_id', 'academic_year_id', 'class_id']);

            foreach ($placements as $placement) {
                $placementMap["{$placement->learner_id}:{$placement->academic_year_id}"] = (int) $placement->class_id;
            }
        }

        $subjectClassMap = [];

        if ($includeSubjects) {
            $subjectIds = collect($data)
                ->pluck('subject_id')
                ->filter(fn ($v): bool => filled($v) && filter_var($v, FILTER_VALIDATE_INT) !== false)
                ->map(fn ($v): int => (int) $v)
                ->unique()
                ->values()
                ->all();

            if ($subjectIds !== []) {
                $subjectClassMap = Subject::whereIn('id', $subjectIds)
                    ->pluck('class_id', 'id')
                    ->map(fn ($classId): ?int => $classId !== null ? (int) $classId : null)
                    ->all();
            }
        }

        return [
            'placementMap' => $placementMap,
            'subjectClassMap' => $subjectClassMap,
        ];
    }

    /**
     * Validasi bahwa baris transaksi milik kelas binaan tutor yang sedang login.
     *
     * @param  array<string, mixed>  $row
     * @param  array{placementMap: array<string, int>, subjectClassMap: array<int, int|null>}|null  $tutorScope
     * @param  array<string, array<int, string>>  $rowErrors
     * @return array<string, array<int, string>>
     */
    protected function appendTutorScopeErrors(array $row, ?array $tutorScope, array $rowErrors, bool $requireSubjectMatch = false): array
    {
        if ($tutorScope === null) {
            return $rowErrors;
        }

        $learnerId = $row['learner_id'] ?? null;
        $academicYearId = $row['academic_year_id'] ?? null;

        if (! filled($learnerId) || ! filled($academicYearId)
            || filter_var($learnerId, FILTER_VALIDATE_INT) === false
            || filter_var($academicYearId, FILTER_VALIDATE_INT) === false) {
            return $rowErrors;
        }

        $assignedClassId = $tutorScope['placementMap'][(int) $learnerId.':'.(int) $academicYearId] ?? null;

        if ($assignedClassId === null) {
            $rowErrors['authorization'][] = 'Peserta didik tidak terdaftar di kelas binaan Anda pada tahun ajaran terkait.';

            return $rowErrors;
        }

        if ($requireSubjectMatch && filled($row['subject_id'] ?? null) && filter_var($row['subject_id'], FILTER_VALIDATE_INT) !== false) {
            $subjectClassId = $tutorScope['subjectClassMap'][(int) $row['subject_id']] ?? null;

            if ($subjectClassId !== $assignedClassId) {
                $rowErrors['authorization'][] = 'Mata pelajaran tidak terdaftar pada kelas binaan peserta didik ini.';
            }
        }

        return $rowErrors;
    }

    /**
     * Siapkan peta anggota kelas & kepemilikan mapel ketika target kelas dipilih eksplisit.
     *
     * @param  array<int, array<string, mixed>>  $data
     * @return array{placementMap: array<string, bool>, subjectClassMap: array<int, int|null>}|null
     */
    protected function prepareTargetClassScope(array $data, ?int $classId = null): ?array
    {
        $targetClassIds = collect($data)
            ->pluck('class_id')
            ->push($classId)
            ->filter(fn ($v): bool => filled($v) && filter_var($v, FILTER_VALIDATE_INT) !== false)
            ->map(fn ($v): int => (int) $v)
            ->unique()
            ->values()
            ->all();

        if ($targetClassIds === []) {
            return null;
        }

        $yearIds = collect($data)
            ->pluck('academic_year_id')
            ->filter(fn ($v): bool => filled($v) && filter_var($v, FILTER_VALIDATE_INT) !== false)
            ->map(fn ($v): int => (int) $v)
            ->unique()
            ->values()
            ->all();

        $placementMap = [];

        $placements = ClassLearner::query()
            ->whereIn('class_id', $targetClassIds)
            ->when($yearIds !== [], fn ($q) => $q->whereIn('academic_year_id', $yearIds))
            ->get(['learner_id', 'academic_year_id', 'class_id']);

        foreach ($placements as $placement) {
            $placementMap["{$placement->learner_id}:{$placement->academic_year_id}:{$placement->class_id}"] = true;
        }

        $subjectIds = collect($data)
            ->pluck('subject_id')
            ->filter(fn ($v): bool => filled($v) && filter_var($v, FILTER_VALIDATE_INT) !== false)
            ->map(fn ($v): int => (int) $v)
            ->unique()
            ->values()
            ->all();

        $subjectClassMap = $subjectIds !== []
            ? Subject::whereIn('id', $subjectIds)
                ->pluck('class_id', 'id')
                ->map(fn ($cid): ?int => $cid !== null ? (int) $cid : null)
                ->all()
            : [];

        return [
            'placementMap' => $placementMap,
            'subjectClassMap' => $subjectClassMap,
        ];
    }

    /**
     * Validasi bahwa peserta didik & mata pelajaran cocok dengan kelas yang dipilih.
     *
     * @param  array<string, mixed>  $row
     * @param  array{placementMap: array<string, bool>, subjectClassMap: array<int, int|null>}|null  $targetClassScope
     * @param  array<string, array<int, string>>  $rowErrors
     * @return array<string, array<int, string>>
     */
    protected function appendTargetClassScopeErrors(array $row, ?int $classId, ?array $targetClassScope, array $rowErrors): array
    {
        if ($targetClassScope === null) {
            return $rowErrors;
        }

        $effectiveClassId = $classId ?? (filled($row['class_id'] ?? null) && filter_var($row['class_id'], FILTER_VALIDATE_INT) !== false
            ? (int) $row['class_id']
            : null);

        if ($effectiveClassId === null) {
            return $rowErrors;
        }

        $learnerId = $row['learner_id'] ?? null;
        $academicYearId = $row['academic_year_id'] ?? null;

        if (filled($learnerId) && filled($academicYearId)
            && filter_var($learnerId, FILTER_VALIDATE_INT) !== false
            && filter_var($academicYearId, FILTER_VALIDATE_INT) !== false) {
            $key = (int) $learnerId.':'.(int) $academicYearId.':'.$effectiveClassId;

            if (! ($targetClassScope['placementMap'][$key] ?? false)) {
                $rowErrors['class_id'][] = 'Peserta didik tidak terdaftar pada kelas dan tahun ajaran yang dipilih.';
            }
        }

        if (filled($row['subject_id'] ?? null) && filter_var($row['subject_id'], FILTER_VALIDATE_INT) !== false) {
            $subjectClassId = $targetClassScope['subjectClassMap'][(int) $row['subject_id']] ?? null;

            if ($subjectClassId !== $effectiveClassId) {
                $rowErrors['subject_id'][] = 'Mata pelajaran tidak terdaftar pada kelas yang dipilih.';
            }
        }

        return $rowErrors;
    }

    /**
     * @param  array<int, array<string, mixed>>  $data
     * @return array<string, array<string, array<string, bool>>>
     */
    protected function preloadValidReferenceIds(array $data, string $type): array
    {
        $rules = $this->validationRulesForType($type);
        $preloaded = [];

        foreach ($rules as $field => $rule) {
            foreach (explode('|', $rule) as $segment) {
                if (! str_starts_with($segment, 'exists:')) {
                    continue;
                }

                $parts = explode(',', substr($segment, 7));
                $table = $parts[0] ?? null;
                $column = $parts[1] ?? 'id';

                if (! $table) {
                    continue;
                }

                $values = collect($data)
                    ->pluck($field)
                    ->filter(fn ($v): bool => filled($v) && filter_var($v, FILTER_VALIDATE_INT) !== false)
                    ->unique()
                    ->values()
                    ->all();

                if ($values === []) {
                    $preloaded[$table][$column] = [];

                    continue;
                }

                $preloaded[$table][$column] = DB::table($table)
                    ->whereIn($column, $values)
                    ->pluck($column)
                    ->mapWithKeys(fn ($val): array => [(string) $val => true])
                    ->all();
            }
        }

        return $preloaded;
    }

    /**
     * @return array<string, string>
     */
    protected function validationRulesForType(string $type): array
    {
        return match ($type) {
            'tutor' => [
                'nip' => 'string',
                'name' => 'required|string',
                'email' => 'required|email',
                'password' => 'string',
            ],
            'learner' => [
                'program_id' => 'integer|exists:programs,id',
                'nis' => 'string',
                'nisn' => 'string',
                'name' => 'required|string',
            ],
            'grade' => [
                'learner_id' => 'integer|exists:learners,id',
                'nis' => 'string',
                'nisn' => 'string',
                'subject_id' => 'required|integer|exists:subjects,id',
                'academic_year_id' => 'required|integer|exists:academic_years,id',
                'semester_id' => 'required|integer|exists:semesters,id',
            ],
            'attendance' => [
                'learner_id' => 'integer|exists:learners,id',
                'nis' => 'string',
                'nisn' => 'string',
                'academic_year_id' => 'required|integer|exists:academic_years,id',
                'semester_id' => 'required|integer|exists:semesters,id',
            ],
            'homeroom-note' => [
                'learner_id' => 'integer|exists:learners,id',
                'nis' => 'string',
                'nisn' => 'string',
                'academic_year_id' => 'required|integer|exists:academic_years,id',
                'semester_id' => 'required|integer|exists:semesters,id',
            ],
            'extracurricular' => [
                'learner_id' => 'integer|exists:learners,id',
                'nis' => 'string',
                'nisn' => 'string',
                'extracurricular_id' => 'required|integer|exists:extracurriculars,id',
                'academic_year_id' => 'required|integer|exists:academic_years,id',
                'semester_id' => 'required|integer|exists:semesters,id',
            ],
            'subject' => [
                'code' => 'required|string',
                'name' => 'required|string',
            ],
            default => [],
        };
    }

    /**
     * @param  array<string, array<string, array<string, bool>>>|null  $preloadedExists
     */
    public function validateRow(array $row, string $type, ?array $preloadedExists = null): array
    {
        $errors = [];
        $rules = $this->validationRulesForType($type);

        foreach ($rules as $field => $rule) {
            $segments = explode('|', $rule);

            if (in_array('required', $segments) && empty($row[$field] ?? '')) {
                $errors[$field][] = "{$field} is required.";
            }

            if (in_array('email', $segments) && filled($row[$field] ?? null)) {
                if (! filter_var($row[$field], FILTER_VALIDATE_EMAIL)) {
                    $errors[$field][] = "{$field} must be a valid email.";
                }
            }

            if (in_array('integer', $segments) && filled($row[$field] ?? null)) {
                if (filter_var($row[$field], FILTER_VALIDATE_INT) === false) {
                    $errors[$field][] = "{$field} must be an integer.";
                }
            }

            foreach ($segments as $segment) {
                if (str_starts_with($segment, 'exists:') && filled($row[$field] ?? null)) {
                    $parts = explode(',', substr($segment, 7));
                    $table = $parts[0] ?? null;
                    $column = $parts[1] ?? 'id';

                    if ($table) {
                        $exists = $preloadedExists !== null
                            ? isset($preloadedExists[$table][$column][(string) $row[$field]])
                            : DB::table($table)->where($column, $row[$field])->exists();

                        if (! $exists) {
                            $errors[$field][] = "{$field} does not exist in {$table}.";
                        }
                    }
                }
            }
        }

        if ($type === 'learner' && ! $this->hasValidIdentity($row)) {
            $errors['identity'][] = 'Isi minimal NISN, NIS, atau nama + tanggal lahir.';
        }

        return $errors;
    }

    public function generateTemplate(string $type): array
    {
        return match ($type) {
            'tutor' => [
                'nip', 'name', 'gender', 'birth_place', 'birth_date',
                'address', 'phone', 'email', 'is_active',
            ],
            'learner' => [
                'program_id', 'nis', 'nisn', 'name', 'gender', 'birth_place',
                'birth_date', 'address', 'status', 'religion',
                'child_order', 'phone', 'admission_date',
                'admission_class', 'admission_status', 'father_name',
                'father_job', 'mother_name', 'mother_job', 'guardian_name',
                'guardian_job', 'report_number',
            ],
            'grade' => [
                'nis', 'nisn', 'name', 'birth_date', 'mother_name', 'subject_id',
                'academic_year_id', 'semester_id', 'task_score', 'pts_score',
                'pas_score', 'practice_score', 'competency_description',
            ],
            'attendance' => [
                'nis', 'nisn', 'name', 'birth_date', 'mother_name',
                'academic_year_id', 'semester_id', 'sick', 'permission', 'absent',
            ],
            'homeroom-note' => [
                'nis', 'nisn', 'name', 'birth_date', 'mother_name',
                'academic_year_id', 'semester_id', 'note',
            ],
            'extracurricular' => [
                'nis', 'nisn', 'name', 'birth_date', 'mother_name',
                'academic_year_id', 'semester_id', 'predicate', 'description',
            ],
            'subject' => [
                'name', 'subject_group', 'description', 'is_active',
            ],
            default => [],
        };
    }
}
