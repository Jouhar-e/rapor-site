<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Learner;
use App\Models\Program;
use App\Models\PromotionMapping;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class PromotionService
{
    private const NEXT_LEVELS = [
        1 => 2,
        2 => 3,
        3 => 4,
        4 => 5,
        5 => 6,
        6 => 7,
        7 => 8,
        8 => 9,
        10 => 11,
        11 => 12,
    ];

    public function __construct(
        protected ClassLearner $classLearner,
        protected PromotionMapping $promotionMapping,
    ) {}

    public function getActiveClasses(AcademicYear $year): Collection
    {
        return Classes::query()
            ->with('program')
            ->where('is_archived', false)
            ->whereHas('classLearners', fn ($query) => $query->where('academic_year_id', $year->id))
            ->get()
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    public function getPromotionCandidates(Classes $sourceClass, ?AcademicYear $year = null): Collection
    {
        return Learner::query()
            ->with('program')
            ->whereHas('classLearners', function ($query) use ($sourceClass, $year): void {
                $query->where('class_id', $sourceClass->id)
                    ->when($year, fn ($builder) => $builder->where('academic_year_id', $year->id));
            })
            ->where('status', 'aktif')
            ->orderBy('name')
            ->get();
    }

    public function suggestDestinationClass(Classes $sourceClass): ?Classes
    {
        $sourceClass->loadMissing('program');
        $level = $this->classLevel($sourceClass);

        if ($level === null) {
            return null;
        }

        $program = $sourceClass->program;
        $destinationProgram = $this->destinationProgramFor($sourceClass);
        $destinationLevel = self::NEXT_LEVELS[$level['number']] ?? null;

        if ($level['number'] === 9 && $this->isProgram($program, 'b')) {
            $destinationLevel = 10;
        } elseif ($level['number'] === 12 && $this->isProgram($program, 'c')) {
            return $sourceClass;
        }

        if (! $destinationProgram || $destinationLevel === null) {
            return null;
        }

        $destinationName = 'Kelas '.$destinationLevel.($level['section'] ? ' '.$level['section'] : '');
        $existingClass = Classes::query()
            ->where('program_id', $destinationProgram->id)
            ->where('name', $destinationName)
            ->first();

        if ($existingClass) {
            return $existingClass;
        }

        $phaseId = $destinationProgram->is($program)
            ? $sourceClass->phase_id
            : Classes::query()
                ->where('program_id', $destinationProgram->id)
                ->where('name', 'like', 'Kelas '.$destinationLevel.'%')
                ->value('phase_id');

        return Classes::firstOrCreate(
            [
                'program_id' => $destinationProgram->id,
                'name' => $destinationName,
            ],
            [
                'phase_id' => $phaseId,
                'status' => 'aktif',
            ],
        );
    }

    public function destinationProgramFor(Classes $sourceClass): ?Program
    {
        $sourceClass->loadMissing('program');
        $level = $this->classLevel($sourceClass);

        if (($level['number'] ?? null) === 9 && $this->isProgram($sourceClass->program, 'b')) {
            return $this->findProgram('c');
        }

        return $sourceClass->program;
    }

    /** @return array<int, array{source_class_id: int, destination_class_id: ?int}> */
    public function suggestMappings(AcademicYear $sourceYear): array
    {
        return $this->getActiveClasses($sourceYear)
            ->map(fn (Classes $sourceClass): array => [
                'source_class_id' => $sourceClass->id,
                'destination_class_id' => $this->suggestDestinationClass($sourceClass)?->id,
            ])
            ->all();
    }

    /** @return array<string, string> */
    public function outcomeOptions(Classes $sourceClass): array
    {
        $level = $this->classLevel($sourceClass);

        if ($level === null) {
            return [
                PromotionMapping::STATUS_PROMOTED => PromotionMapping::statusLabel(PromotionMapping::STATUS_PROMOTED),
                PromotionMapping::STATUS_RETAINED => PromotionMapping::statusLabel(PromotionMapping::STATUS_RETAINED),
            ];
        }

        if ($level['number'] === 9 && $this->isProgram($sourceClass->program, 'b')) {
            return [
                PromotionMapping::STATUS_GRADUATED_EXTERNAL => PromotionMapping::statusLabel(PromotionMapping::STATUS_GRADUATED_EXTERNAL),
                PromotionMapping::STATUS_GRADUATED_CONTINUE_PAKET_C => PromotionMapping::statusLabel(PromotionMapping::STATUS_GRADUATED_CONTINUE_PAKET_C),
                PromotionMapping::STATUS_RETAINED => PromotionMapping::statusLabel(PromotionMapping::STATUS_RETAINED),
            ];
        }

        if ($level['number'] === 12 && $this->isProgram($sourceClass->program, 'c')) {
            return [
                PromotionMapping::STATUS_GRADUATED => PromotionMapping::statusLabel(PromotionMapping::STATUS_GRADUATED),
            ];
        }

        return [
            PromotionMapping::STATUS_PROMOTED => PromotionMapping::statusLabel(PromotionMapping::STATUS_PROMOTED),
            PromotionMapping::STATUS_RETAINED => PromotionMapping::statusLabel(PromotionMapping::STATUS_RETAINED),
        ];
    }

    public function defaultOutcome(Classes $sourceClass): string
    {
        $level = $this->classLevel($sourceClass);

        if ($level === null) {
            return PromotionMapping::STATUS_PROMOTED;
        }

        if ($level['number'] === 9 && $this->isProgram($sourceClass->program, 'b')) {
            return PromotionMapping::STATUS_GRADUATED_EXTERNAL;
        }

        if ($level['number'] === 12 && $this->isProgram($sourceClass->program, 'c')) {
            return PromotionMapping::STATUS_GRADUATED;
        }

        return PromotionMapping::STATUS_PROMOTED;
    }

    public function requiresDestinationClass(Classes $sourceClass): bool
    {
        $level = $this->classLevel($sourceClass);

        return ! (
            ($level['number'] ?? null) === 9 && $this->isProgram($sourceClass->program, 'b')
            || ($level['number'] ?? null) === 12 && $this->isProgram($sourceClass->program, 'c')
        );
    }

    public function promoteLearner(
        Learner $learner,
        Classes $destinationClass,
        AcademicYear $newYear,
    ): ClassLearner {
        return $this->classLearner->updateOrCreate(
            [
                'learner_id' => $learner->id,
                'academic_year_id' => $newYear->id,
            ],
            ['class_id' => $destinationClass->id],
        );
    }

    public function generatePromotions(PromotionMapping $mapping): Collection
    {
        $candidates = $this->getPromotionCandidates($mapping->sourceClass, $mapping->academicYear);

        return $candidates->map(fn (Learner $learner): array => [
            'learner' => $learner,
            'source_class' => $mapping->sourceClass,
            'destination_class' => $mapping->destinationClass,
            'status' => $this->defaultOutcome($mapping->sourceClass),
        ]);
    }

    /** @param array<int|string, string> $learnerDecisions */
    public function executePromotions(
        AcademicYear $sourceYear,
        AcademicYear $destYear,
        array $learnerDecisions = [],
        bool $activateTargetYear = true,
        bool $archiveSourceYear = false,
    ): array {
        if ($sourceYear->is($destYear)) {
            throw new InvalidArgumentException('Tahun ajaran sumber dan tujuan harus berbeda.');
        }

        $mappings = PromotionMapping::query()
            ->with(['sourceClass.program', 'destinationClass.program'])
            ->where('academic_year_id', $sourceYear->id)
            ->whereNull('promoted_at')
            ->get();

        $results = [];

        DB::transaction(function () use (
            $mappings,
            $sourceYear,
            $destYear,
            $learnerDecisions,
            $activateTargetYear,
            $archiveSourceYear,
            &$results,
        ): void {
            $now = now();

            foreach ($mappings as $mapping) {
                $candidates = $this->getPromotionCandidates($mapping->sourceClass, $sourceYear);
                $count = 0;

                foreach ($candidates as $learner) {
                    $status = $learnerDecisions[$learner->id] ?? $this->defaultOutcome($mapping->sourceClass);
                    $options = $this->outcomeOptions($mapping->sourceClass);

                    if (! array_key_exists($status, $options)) {
                        throw new InvalidArgumentException("Status promosi tidak sesuai untuk kelas {$mapping->sourceClass->name}.");
                    }

                    $this->applyOutcome($learner, $mapping, $destYear, $status);

                    DB::table('promotion_results')->updateOrInsert(
                        [
                            'promotion_mapping_id' => $mapping->id,
                            'learner_id' => $learner->id,
                        ],
                        [
                            'target_academic_year_id' => $destYear->id,
                            'status' => $status,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ],
                    );

                    $count++;
                }

                $mapping->promoted_at = $now;
                $mapping->save();

                $results[] = [
                    'mapping' => $mapping,
                    'count' => $count,
                ];
            }

            if ($activateTargetYear) {
                AcademicYear::query()
                    ->where('id', '!=', $destYear->id)
                    ->update(['is_active' => false]);

                $destYear->update(['is_active' => true]);
            }

            if ($archiveSourceYear) {
                $sourceYear->update([
                    'is_active' => false,
                    'is_archived' => true,
                ]);
            }
        });

        return $results;
    }

    protected function applyOutcome(
        Learner $learner,
        PromotionMapping $mapping,
        AcademicYear $destYear,
        string $status,
    ): void {
        if (in_array($status, [
            PromotionMapping::STATUS_GRADUATED_EXTERNAL,
            PromotionMapping::STATUS_GRADUATED,
        ], true)) {
            $learner->update(['status' => 'alumni']);

            return;
        }

        if ($status === PromotionMapping::STATUS_RETAINED) {
            $destinationClass = $mapping->sourceClass;
        } else {
            $destinationClass = $mapping->destinationClass;
        }

        if (! $destinationClass) {
            throw new RuntimeException('Pilih kelas tujuan sebelum menempatkan peserta didik.');
        }

        if ($status === PromotionMapping::STATUS_GRADUATED_CONTINUE_PAKET_C) {
            if (! $this->isClassTenPaketC($destinationClass)) {
                throw new InvalidArgumentException('Kelulusan lanjut Paket C harus menggunakan kelas 10 Paket C.');
            }

            $learner->update([
                'program_id' => $destinationClass->program_id,
                'status' => 'aktif',
            ]);
        }

        $this->promoteLearner($learner, $destinationClass, $destYear);
    }

    protected function isClassTenPaketC(Classes $class): bool
    {
        $level = $this->classLevel($class);

        return $level !== null
            && $level['number'] === 10
            && $this->isProgram($class->program, 'c');
    }

    /** @return array{number: int, section: string}|null */
    protected function classLevel(Classes $class): ?array
    {
        if (! preg_match('/(\d{1,2})\s*([A-D])?\s*$/i', trim($class->name), $matches)) {
            return null;
        }

        return [
            'number' => (int) $matches[1],
            'section' => strtoupper($matches[2] ?? ''),
        ];
    }

    protected function isProgram(?Program $program, string $package): bool
    {
        if (! $program) {
            return false;
        }

        $value = strtolower(preg_replace('/[^a-z]/i', '', $program->name.' '.$program->code) ?? '');

        return str_contains($value, 'paket'.$package)
            || $value === $package
            || str_contains($value, 'p'.$package);
    }

    protected function findProgram(string $package): ?Program
    {
        return Program::query()
            ->where(function ($query) use ($package): void {
                $query->whereRaw('LOWER(name) LIKE ?', ['%paket '.$package.'%'])
                    ->orWhereRaw('LOWER(code) = ?', ['p'.$package])
                    ->orWhereRaw('LOWER(code) = ?', [$package]);
            })
            ->orderBy('id')
            ->first();
    }

    public function archiveYear(AcademicYear $year): void
    {
        $year->update(['is_active' => false, 'is_archived' => true]);
    }

    public function activateYear(AcademicYear $year): void
    {
        $year->update(['is_active' => true, 'is_archived' => false]);
    }
}
