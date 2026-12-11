<?php

namespace App\Filament\Resources\Classes\Pages;

use App\Filament\Resources\Classes\ClassesResource;
use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Grade;
use App\Models\Learner;
use App\Models\Program;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ManageClassLearners extends Page
{
    protected static string $resource = ClassesResource::class;

    protected static ?string $title = 'Peserta Didik';

    protected string $view = 'filament.resources.classes.pages.manage-class-learners';

    public Classes $class;

    public ?int $academic_year_id = null;

    public Collection $registeredLearners;

    public Collection $unregisteredLearners;

    public array $lockedLearnerIds = [];

    public array $previousClassMap = [];

    public array $previousClassIdMap = [];

    public array $previousClassOptions = [];

    public ?string $searchRegistered = '';

    public ?string $searchAvailable = '';

    public ?int $filterProgram = null;

    public ?string $filterGender = null;

    public ?string $filterPreviousClass = null;

    public array $selectedRegistered = [];

    public array $selectedAvailable = [];

    public int $perPage = 100;

    public bool $hasMoreAvailable = false;

    public int $classCapacity = 50;

    public function mount($record): void
    {
        $this->class = Classes::findOrFail($record);
        $this->classCapacity = max($this->classCapacity, 1);

        $activeYear = AcademicYear::where('is_active', true)->where('is_archived', false)->first();
        $this->academic_year_id = $activeYear?->id;

        $this->loadLearners();
    }

    public function loadLearners(): void
    {
        $this->registeredLearners = ClassLearner::where('class_id', $this->class->id)
            ->when($this->academic_year_id, fn ($q) => $q->where('academic_year_id', $this->academic_year_id))
            ->when($this->searchRegistered, fn ($q) => $q->whereHas('learner', fn ($q) => $q
                ->where('name', 'like', "%{$this->searchRegistered}%")
                ->orWhere('nis', 'like', "%{$this->searchRegistered}%")))
            ->with(['learner', 'academicYear'])
            ->get();

        $regLearnerIds = $this->registeredLearners->pluck('learner_id')->filter()->values();
        $this->lockedLearnerIds = [];
        if ($regLearnerIds->isNotEmpty() && $this->academic_year_id) {
            $this->lockedLearnerIds = Grade::whereIn('learner_id', $regLearnerIds)
                ->where('academic_year_id', $this->academic_year_id)
                ->distinct('learner_id')
                ->pluck('learner_id')
                ->toArray();
        }

        $baseAvailableQuery = $this->getBaseAvailableLearnersQuery();
        $previousPlacements = $this->getPreviousPlacementsQuery($baseAvailableQuery);
        $this->loadPreviousClassOptions($baseAvailableQuery, $previousPlacements);

        $availableQuery = $this->applyPreviousClassFilter(clone $baseAvailableQuery, $previousPlacements)
            ->orderBy('name');
        $totalAvailable = $availableQuery->count();
        $this->unregisteredLearners = $availableQuery->with('program')->take($this->perPage)->get();
        $this->hasMoreAvailable = $this->perPage < $totalAvailable;

        if ($this->unregisteredLearners->isNotEmpty()) {
            $prev = (clone $previousPlacements)
                ->whereIn('learner_id', $this->unregisteredLearners->pluck('id'))
                ->with(['classes:id,name', 'academicYear:id,start_date'])
                ->get()
                ->groupBy('learner_id');

            $this->previousClassMap = $prev->map(function ($items): string {
                $last = $items->sortByDesc(fn (ClassLearner $item) => $item->academicYear?->start_date)->first();

                return $last?->classes?->name ?? '-';
            })->toArray();
            $this->previousClassIdMap = $prev->map(function ($items): ?int {
                $last = $items->sortByDesc(fn (ClassLearner $item) => $item->academicYear?->start_date)->first();

                return $last?->class_id;
            })->filter()->toArray();
        } else {
            $this->previousClassMap = [];
            $this->previousClassIdMap = [];
        }
    }

    public function addToClass(int $learnerId): void
    {
        if (! $this->academic_year_id) {
            Notification::make()
                ->warning()
                ->title('Pilih tahun ajaran terlebih dahulu')
                ->send();

            return;
        }

        $alreadyInAnyClass = ClassLearner::where('learner_id', $learnerId)
            ->where('academic_year_id', $this->academic_year_id)
            ->exists();

        if ($alreadyInAnyClass) {
            Notification::make()
                ->warning()
                ->title('Peserta didik sudah terdaftar')
                ->body('Peserta didik ini sudah terdaftar di kelas lain pada tahun ajaran yang sama.')
                ->send();

            return;
        }

        ClassLearner::create([
            'learner_id' => $learnerId,
            'class_id' => $this->class->id,
            'academic_year_id' => $this->academic_year_id,
        ]);

        $this->selectedAvailable = [];
        $this->loadLearners();
    }

    public function removeFromClass(int $classLearnerId): void
    {
        $cl = ClassLearner::where('id', $classLearnerId)
            ->where('class_id', $this->class->id)
            ->first();

        if (! $cl) {
            return;
        }

        if (in_array($cl->learner_id, $this->lockedLearnerIds)) {
            Notification::make()
                ->warning()
                ->title('Tidak dapat mengeluarkan')
                ->body('Peserta didik ini masih memiliki data nilai.')
                ->persistent()
                ->send();

            return;
        }

        $cl->delete();
        $this->selectedRegistered = [];
        $this->loadLearners();
    }

    public function addMultipleToClass(): void
    {
        if (empty($this->selectedAvailable)) {
            Notification::make()
                ->warning()
                ->title('Pilih peserta didik terlebih dahulu')
                ->send();

            return;
        }

        if (! $this->academic_year_id) {
            Notification::make()
                ->warning()
                ->title('Pilih tahun ajaran terlebih dahulu')
                ->send();

            return;
        }

        $count = $this->bulkAssignLearners($this->selectedAvailable);

        Notification::make()
            ->success()
            ->title("{$count} peserta didik berhasil ditambahkan")
            ->send();

        $this->selectedAvailable = [];
        $this->loadLearners();
    }

    public function removeMultipleFromClass(): void
    {
        if (empty($this->selectedRegistered)) {
            Notification::make()
                ->warning()
                ->title('Pilih peserta didik terlebih dahulu')
                ->send();

            return;
        }

        $baseQuery = ClassLearner::whereIn('id', $this->selectedRegistered)
            ->where('class_id', $this->class->id);

        $blocked = $this->lockedLearnerIds !== []
            ? (clone $baseQuery)->whereIn('learner_id', $this->lockedLearnerIds)->count()
            : 0;

        $removed = (clone $baseQuery)
            ->when($this->lockedLearnerIds !== [], fn ($q) => $q->whereNotIn('learner_id', $this->lockedLearnerIds))
            ->delete();

        if ($blocked > 0) {
            Notification::make()
                ->warning()
                ->title("{$removed} dikeluarkan, {$blocked} tidak bisa (memiliki nilai)")
                ->persistent()
                ->send();
        } elseif ($removed > 0) {
            Notification::make()
                ->success()
                ->title("{$removed} peserta didik berhasil dikeluarkan")
                ->send();
        }

        $this->selectedRegistered = [];
        $this->loadLearners();
    }

    public function moveAllFiltered(): void
    {
        if (! $this->academic_year_id) {
            Notification::make()
                ->warning()
                ->title('Pilih tahun ajaran terlebih dahulu')
                ->send();

            return;
        }

        $baseQuery = $this->getBaseAvailableLearnersQuery();
        $previousPlacements = $this->getPreviousPlacementsQuery($baseQuery);
        $query = $this->applyPreviousClassFilter(clone $baseQuery, $previousPlacements);

        $toMove = $query->pluck('id')->all();

        if (empty($toMove)) {
            Notification::make()
                ->warning()
                ->title('Tidak ada peserta yang cocok dengan filter')
                ->send();

            return;
        }

        $count = $this->bulkAssignLearners($toMove);

        Notification::make()
            ->success()
            ->title("{$count} peserta didik berhasil ditambahkan")
            ->send();

        $this->selectedAvailable = [];
        $this->loadLearners();
    }

    public function clearClass(): void
    {
        $baseQuery = ClassLearner::where('class_id', $this->class->id)
            ->when($this->academic_year_id, fn ($q) => $q->where('academic_year_id', $this->academic_year_id));

        $blocked = $this->lockedLearnerIds !== []
            ? (clone $baseQuery)->whereIn('learner_id', $this->lockedLearnerIds)->count()
            : 0;

        $removed = (clone $baseQuery)
            ->when($this->lockedLearnerIds !== [], fn ($q) => $q->whereNotIn('learner_id', $this->lockedLearnerIds))
            ->delete();

        if ($blocked > 0) {
            Notification::make()
                ->warning()
                ->title("{$removed} dikeluarkan, {$blocked} tidak bisa (memiliki nilai)")
                ->persistent()
                ->send();
        } elseif ($removed > 0) {
            Notification::make()
                ->success()
                ->title("Kelas dikosongkan ({$removed} peserta didik)")
                ->send();
        }

        $this->selectedRegistered = [];
        $this->loadLearners();
    }

    /**
     * @param  array<int, int|string>  $learnerIds
     */
    protected function bulkAssignLearners(array $learnerIds): int
    {
        $uniqueIds = collect($learnerIds)->map(fn ($id): int => (int) $id)->unique()->values();

        if ($uniqueIds->isEmpty()) {
            return 0;
        }

        $now = now();
        $inserted = 0;

        DB::transaction(function () use ($uniqueIds, $now, &$inserted): void {
            $rows = $uniqueIds->map(fn (int $learnerId): array => [
                'learner_id' => $learnerId,
                'class_id' => $this->class->id,
                'academic_year_id' => $this->academic_year_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($rows->chunk(500) as $chunk) {
                $inserted += ClassLearner::insertOrIgnore($chunk->all());
            }
        });

        return $inserted;
    }

    public function selectAllRegistered(): void
    {
        $ids = $this->registeredLearners->pluck('id')->toArray();
        $this->selectedRegistered = count($this->selectedRegistered) === count($ids)
            ? []
            : $ids;
    }

    public function selectAllAvailable(): void
    {
        $ids = $this->unregisteredLearners->pluck('id')->toArray();
        $this->selectedAvailable = count($this->selectedAvailable) === count($ids)
            ? []
            : $ids;
    }

    public function loadMore(): void
    {
        $this->perPage += 100;
        $this->loadLearners();
    }

    public function updatedSearchRegistered(): void
    {
        $this->loadLearners();
    }

    public function updatedSearchAvailable(): void
    {
        $this->perPage = 100;
        $this->loadLearners();
    }

    public function updatedFilterProgram(): void
    {
        $this->perPage = 100;
        $this->loadLearners();
    }

    public function updatedFilterGender(): void
    {
        $this->perPage = 100;
        $this->loadLearners();
    }

    public function updatedFilterPreviousClass(): void
    {
        $this->perPage = 100;
        $this->loadLearners();
    }

    public function updatedAcademicYearId(): void
    {
        $this->perPage = 100;
        $this->loadLearners();
    }

    public function getProgramOptions(): array
    {
        return Program::where('is_active', true)
            ->pluck('name', 'id')
            ->toArray();
    }

    protected function getBaseAvailableLearnersQuery(): Builder
    {
        return Learner::query()
            ->where('status', 'aktif')
            ->when($this->academic_year_id, fn (Builder $query) => $query->whereNotExists(
                fn ($subQuery) => $subQuery->selectRaw('1')
                    ->from('class_learners')
                    ->whereColumn('class_learners.learner_id', 'learners.id')
                    ->where('class_learners.academic_year_id', $this->academic_year_id),
            ))
            ->when($this->searchAvailable, fn (Builder $query) => $query->where(function (Builder $query): void {
                $query->where('name', 'like', "%{$this->searchAvailable}%")
                    ->orWhere('nis', 'like', "%{$this->searchAvailable}%");
            }))
            ->when($this->filterProgram, fn (Builder $query) => $query->where('program_id', $this->filterProgram))
            ->when($this->filterGender, fn (Builder $query) => $query->where('gender', $this->filterGender));
    }

    protected function getPreviousPlacementsQuery(Builder $availableLearners): Builder
    {
        $academicYearStartDate = $this->academic_year_id
            ? AcademicYear::query()->whereKey($this->academic_year_id)->value('start_date')
            : null;

        return ClassLearner::query()
            ->whereIn('learner_id', (clone $availableLearners)->select('learners.id'))
            ->when(
                $academicYearStartDate,
                fn (Builder $query) => $query->whereHas(
                    'academicYear',
                    fn (Builder $academicYearQuery) => $academicYearQuery->where('start_date', '<', $academicYearStartDate),
                ),
                fn (Builder $query) => $query->where('academic_year_id', '<', $this->academic_year_id ?? 0),
            );
    }

    protected function loadPreviousClassOptions(Builder $availableLearners, Builder $previousPlacements): void
    {
        $classIds = (clone $previousPlacements)->select('class_id');

        $this->previousClassOptions = Classes::query()
            ->whereIn('id', $classIds)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(fn (string $name, int|string $id): array => [(string) $id => $name])
            ->all();

        $learnersWithoutPreviousClass = (clone $availableLearners)
            ->whereNotIn('learners.id', (clone $previousPlacements)->select('learner_id'))
            ->exists();

        if ($learnersWithoutPreviousClass) {
            $this->previousClassOptions['none'] = 'Belum Pernah Punya Kelas';
        }
    }

    protected function applyPreviousClassFilter(Builder $query, Builder $previousPlacements): Builder
    {
        if ($this->filterPreviousClass === 'none') {
            return $query->whereNotIn('learners.id', (clone $previousPlacements)->select('learner_id'));
        }

        if (filled($this->filterPreviousClass)) {
            return $query->whereIn(
                'learners.id',
                (clone $previousPlacements)
                    ->where('class_id', (int) $this->filterPreviousClass)
                    ->select('learner_id'),
            );
        }

        return $query;
    }

    protected function getViewData(): array
    {
        return [
            'academicYears' => AcademicYear::where('is_archived', false)
                ->orderByDesc('id')
                ->get(),
            'programOptions' => Program::where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id'),
        ];
    }

    public function getClassCount(): int
    {
        return $this->registeredLearners->count();
    }

    public function getCapacityPercent(): float
    {
        if ($this->classCapacity <= 0) {
            return 0;
        }

        return round(($this->getClassCount() / $this->classCapacity) * 100, 1);
    }

    public function getCapacityColor(): string
    {
        $pct = $this->getCapacityPercent();
        if ($pct >= 100) {
            return 'danger';
        }
        if ($pct >= 80) {
            return 'warning';
        }

        return 'success';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')->outlined()
                ->label('Kembali')
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => ClassesResource::getUrl('index'))
                ->color('gray'),
        ];
    }
}
