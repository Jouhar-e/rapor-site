<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\HomeroomNote;
use App\Models\Learner;
use App\Models\LearnerExtracurricular;
use App\Models\Subject;
use App\Models\SubjectGroup;
use App\Models\Tutor;
use App\Models\User;
use App\Observers\AuditLogObserver;
use App\Services\DTOs\ImportResult;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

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
     * Cari siswa dengan prioritas NISN → NIS → nama + tanggal lahir + nama ibu.
     *
     * @param  array<string, mixed>  $row
     * @return array{learner: ?Learner, error: ?string, method: ?string}
     */
    public function identifyLearner(array $row): array
    {
        $method = $this->identityMethod($row);
        $matched = [];

        $nisn = trim((string) ($row['nisn'] ?? ''));
        if ($nisn !== '') {
            $found = Learner::where('nisn', $nisn)->limit(2)->get();

            if ($found->count() > 1) {
                return ['learner' => null, 'error' => "NISN '{$nisn}' cocok dengan lebih dari satu siswa.", 'method' => $method];
            }

            $matched[] = $found->first();
        }

        $nis = trim((string) ($row['nis'] ?? ''));
        if ($nis !== '') {
            $found = Learner::where('nis', $nis)->limit(2)->get();

            if ($found->count() > 1) {
                return ['learner' => null, 'error' => "NIS '{$nis}' cocok dengan lebih dari satu siswa.", 'method' => $method];
            }

            $matched[] = $found->first();
        }

        $name = $this->normalizeText($row['name'] ?? null);
        $birthDate = $this->normalizeDate($row['birth_date'] ?? null);
        $motherName = $this->normalizeText($row['mother_name'] ?? null);

        if ($name !== null && $birthDate !== null && $motherName !== null) {
            $found = Learner::query()
                ->whereRaw('LOWER(TRIM(name)) = ?', [$name])
                ->whereDate('birth_date', $birthDate)
                ->whereRaw("LOWER(TRIM(COALESCE(mother_name, ''))) = ?", [$motherName])
                ->limit(2)
                ->get();

            if ($found->count() > 1) {
                return ['learner' => null, 'error' => 'Kombinasi nama + tanggal lahir + nama ibu cocok dengan lebih dari satu siswa.', 'method' => $method];
            }

            $matched[] = $found->first();
        }

        $learners = collect($matched)->filter()->keyBy('id');

        if ($learners->count() > 1) {
            return [
                'learner' => null,
                'error' => 'Identitas bertentangan: NISN, NIS, dan kombinasi nama + tanggal lahir + nama ibu mengarah ke siswa yang berbeda.',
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
            'nisn' => trim((string) ($row['nisn'] ?? '')) ?: null,
            'nis' => trim((string) ($row['nis'] ?? '')) ?: null,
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
        return filled(trim((string) ($row['nisn'] ?? '')))
            || filled(trim((string) ($row['nis'] ?? '')))
            || ($this->normalizeText($row['name'] ?? null) !== null
                && $this->normalizeDate($row['birth_date'] ?? null) !== null
                && $this->normalizeText($row['mother_name'] ?? null) !== null);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function identityMethod(array $row): string
    {
        $parts = [];

        if (trim((string) ($row['nisn'] ?? '')) !== '') {
            $parts[] = 'NISN';
        }

        if (trim((string) ($row['nis'] ?? '')) !== '') {
            $parts[] = 'NIS';
        }

        if ($this->normalizeText($row['name'] ?? null) !== null
            && $this->normalizeDate($row['birth_date'] ?? null) !== null
            && $this->normalizeText($row['mother_name'] ?? null) !== null) {
            $parts[] = 'nama + tanggal lahir + nama ibu';
        }

        return implode(' → ', $parts) ?: '-';
    }

    protected function normalizeText(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $normalized = preg_replace('/\s+/', ' ', trim(mb_strtolower((string) $value)));

        return $normalized === '' ? null : $normalized;
    }

    protected function normalizeDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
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

            if ($tutor) {
                $updateData = collect($row)->except('password')->toArray();

                if ($nip !== null) {
                    $updateData['nip'] = $nip;
                } else {
                    unset($updateData['nip']);
                }

                $updateData['birth_date'] = ! empty($updateData['birth_date']) ? $updateData['birth_date'] : null;
                $tutor->update($updateData);
                $tutor->user->update([
                    'name' => $row['name'],
                    'email' => $row['email'],
                ]);
                $updated++;
            } else {
                $user = User::firstOrCreate(
                    ['email' => $row['email']],
                    [
                        'name' => $row['name'],
                        'password' => Hash::make($row['password'] ?? 'password123'),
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
            }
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

        foreach ($data as $index => $row) {
            $rowErrors = $this->validateRow($row, 'learner');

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

            foreach (['birth_date', 'admission_date'] as $dateField) {
                if (empty($learnerData[$dateField])) {
                    $learnerData[$dateField] = null;
                }
            }

            foreach (['child_order'] as $intField) {
                if (isset($learnerData[$intField]) && ($learnerData[$intField] === '' || $learnerData[$intField] === '-')) {
                    $learnerData[$intField] = null;
                }
            }

            $learner = $identity['learner'];

            foreach (['nis', 'nisn'] as $identifierField) {
                if (array_key_exists($identifierField, $learnerData) && trim((string) ($learnerData[$identifierField] ?? '')) === '') {
                    if ($learner) {
                        unset($learnerData[$identifierField]);
                    } else {
                        $learnerData[$identifierField] = null;
                    }
                }
            }

            if ($learner) {
                if ($mode === self::MODE_SKIP) {
                    $skipped++;

                    continue;
                }

                $learner->update($learnerData);
                $updated++;
            } else {
                $learner = $this->learner->create($learnerData);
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

    public function importGrades(array $data): ImportResult
    {
        return AuditLogObserver::withoutLogging(fn (): ImportResult => $this->importGradesWithoutAudit($data));
    }

    protected function importGradesWithoutAudit(array $data): ImportResult
    {
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($data as $index => $row) {
            $identity = $this->resolveTransactionLearner($row);
            $row['learner_id'] ??= $identity['learner']?->id;

            $rowErrors = $this->validateRow($row, 'grade');

            if ($identity['error']) {
                $rowErrors['identity'][] = $identity['error'];
            } elseif (! $identity['learner'] && empty($row['learner_id'])) {
                $rowErrors['identity'][] = 'Peserta didik tidak ditemukan dari NISN, NIS, atau nama + tanggal lahir + nama ibu.';
            }

            if (! empty($rowErrors)) {
                $skipped++;
                $errors[] = ['row' => $index + 1, 'errors' => $rowErrors, 'context' => $this->identityContext($row)];

                continue;
            }

            $exists = $this->grade
                ->where('learner_id', $row['learner_id'])
                ->where('subject_id', $row['subject_id'])
                ->where('academic_year_id', $row['academic_year_id'])
                ->where('semester_id', $row['semester_id'])
                ->exists();

            $row['status'] = 'published';

            if ($exists) {
                $grade = $this->grade
                    ->where('learner_id', $row['learner_id'])
                    ->where('subject_id', $row['subject_id'])
                    ->where('academic_year_id', $row['academic_year_id'])
                    ->where('semester_id', $row['semester_id'])
                    ->first();

                $updateData = [
                    'task_score' => $row['task_score'] === '' || $row['task_score'] === null ? 0 : $row['task_score'],
                    'pts_score' => $row['pts_score'] === '' || $row['pts_score'] === null ? 0 : $row['pts_score'],
                    'pas_score' => $row['pas_score'] === '' || $row['pas_score'] === null ? 0 : $row['pas_score'],
                    'practice_score' => $row['practice_score'] === '' || $row['practice_score'] === null ? 0 : $row['practice_score'],
                    'status' => $row['status'],
                ];

                if (isset($row['competency_description'])) {
                    $updateData['competency_description'] = $row['competency_description'];
                }

                $grade->update($updateData);

                $service = app(GradeService::class);
                $service->calculateAndSave($grade);

                $updated++;
            } else {
                $grade = $this->grade->create($row);

                $service = app(GradeService::class);
                $service->calculateAndSave($grade);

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

    public function importAttendances(array $data): ImportResult
    {
        return AuditLogObserver::withoutLogging(fn (): ImportResult => $this->importAttendancesWithoutAudit($data));
    }

    protected function importAttendancesWithoutAudit(array $data): ImportResult
    {
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($data as $index => $row) {
            $identity = $this->resolveTransactionLearner($row);
            $row['learner_id'] ??= $identity['learner']?->id;

            $rowErrors = $this->validateRow($row, 'attendance');

            if ($identity['error']) {
                $rowErrors['identity'][] = $identity['error'];
            } elseif (! $identity['learner'] && empty($row['learner_id'])) {
                $rowErrors['identity'][] = 'Peserta didik tidak ditemukan dari NISN, NIS, atau nama + tanggal lahir + nama ibu.';
            }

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

    public function importHomeroomNotes(array $data): ImportResult
    {
        return AuditLogObserver::withoutLogging(fn (): ImportResult => $this->importHomeroomNotesWithoutAudit($data));
    }

    protected function importHomeroomNotesWithoutAudit(array $data): ImportResult
    {
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($data as $index => $row) {
            $identity = $this->resolveTransactionLearner($row);
            $row['learner_id'] ??= $identity['learner']?->id;

            $rowErrors = $this->validateRow($row, 'homeroom-note');

            if ($identity['error']) {
                $rowErrors['identity'][] = $identity['error'];
            } elseif (! $identity['learner'] && empty($row['learner_id'])) {
                $rowErrors['identity'][] = 'Peserta didik tidak ditemukan dari NISN, NIS, atau nama + tanggal lahir + nama ibu.';
            }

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

    public function importExtracurriculars(array $data): ImportResult
    {
        return AuditLogObserver::withoutLogging(fn (): ImportResult => $this->importExtracurricularsWithoutAudit($data));
    }

    protected function importExtracurricularsWithoutAudit(array $data): ImportResult
    {
        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($data as $index => $row) {
            $identity = $this->resolveTransactionLearner($row);
            $row['learner_id'] ??= $identity['learner']?->id;

            $rowErrors = $this->validateRow($row, 'extracurricular');

            if ($identity['error']) {
                $rowErrors['identity'][] = $identity['error'];
            } elseif (! $identity['learner'] && empty($row['learner_id'])) {
                $rowErrors['identity'][] = 'Peserta didik tidak ditemukan dari NISN, NIS, atau nama + tanggal lahir + nama ibu.';
            }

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

            $subject = Subject::where('class_id', $classId)
                ->where('name', $row['name'])
                ->first();

            if (! $subject) {
                $subject = Subject::where('class_id', $classId)
                    ->where('code', $row['code'])
                    ->first();
            }

            if (! $subject && Subject::where('code', $row['code'])->exists()) {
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
                Subject::create([
                    'code' => $row['code'],
                    'name' => $row['name'],
                    'class_id' => $classId,
                    'subject_group_id' => $subjectGroupId,
                    'description' => $row['description'] ?? '',
                    'is_active' => $row['is_active'] ?? true,
                ]);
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

    public function validateRow(array $row, string $type): array
    {
        $errors = [];

        $rules = match ($type) {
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

        foreach ($rules as $field => $rule) {
            $segments = explode('|', $rule);

            if (in_array('required', $segments) && empty($row[$field] ?? '')) {
                $errors[$field][] = "{$field} is required.";
            }

            if (isset($row[$field]) && in_array('email', $segments)) {
                if (! filter_var($row[$field], FILTER_VALIDATE_EMAIL)) {
                    $errors[$field][] = "{$field} must be a valid email.";
                }
            }

            if (isset($row[$field]) && in_array('integer', $segments)) {
                if (! filter_var($row[$field], FILTER_VALIDATE_INT)) {
                    $errors[$field][] = "{$field} must be an integer.";
                }
            }

            foreach ($segments as $segment) {
                if (str_starts_with($segment, 'exists:') && filled($row[$field] ?? null)) {
                    $parts = explode(',', substr($segment, 7));
                    $table = $parts[0] ?? null;
                    $column = $parts[1] ?? 'id';

                    if ($table && ! DB::table($table)->where($column, $row[$field])->exists()) {
                        $errors[$field][] = "{$field} does not exist in {$table}.";
                    }
                }
            }
        }

        if ($type === 'learner' && ! $this->hasValidIdentity($row)) {
            $errors['identity'][] = 'Isi minimal NISN, NIS, atau nama + tanggal lahir + nama ibu.';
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
