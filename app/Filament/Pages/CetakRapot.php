<?php

namespace App\Filament\Pages;

use App\Models\Classes;
use App\Models\ClassLearner;
use App\Services\ReportCardService;
use App\Support\ReferenceDataCache;
use BackedEnum;
use Filament\Actions\Action as TableAction;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

class CetakRapot extends Page implements HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $title = 'Cetak Rapot';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-printer';

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 99;

    protected ?string $heading = 'Cetak Rapot';

    protected string $view = 'filament.pages.cetak-rapot';

    public function getBreadcrumbs(): array
    {
        return [
            route('filament.admin.pages.dashboard') => 'Beranda',
            'Akademik',
            'Cetak Rapot',
        ];
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user->can('report.view') || $user->can('learner-report.view');
    }

    public ?array $filters = [];

    public function mount(): void
    {
        $activeAcademicYear = ReferenceDataCache::activeAcademicYear();
        $activeAcademicYearId = $activeAcademicYear['id'] ?? null;
        $activeSemesterId = $activeAcademicYear
            ? (ReferenceDataCache::activeSemesterForYear($activeAcademicYear['id'])['id'] ?? null)
            : null;

        $this->form->fill([
            'academic_year_id' => $activeAcademicYearId,
            'semester_id' => $activeSemesterId,
        ]);
    }

    public function updated($propertyName): void
    {
        if (str_starts_with($propertyName, 'filters.')) {
            $this->resetTable();
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->options(fn (): array => ReferenceDataCache::academicYearOptions())
                    ->placeholder('Pilih Tahun Ajaran')
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set): void {
                        $activeSemester = filled($state)
                            ? ReferenceDataCache::activeSemesterForYear((int) $state)
                            : null;
                        $set('semester_id', $activeSemester['id'] ?? null);
                        $set('class_id', null);
                        $this->resetTable();
                    }),
                Select::make('semester_id')
                    ->label('Semester')
                    ->live()
                    ->options(fn (callable $get): array => ReferenceDataCache::semesterOptions(
                        filled($get('academic_year_id')) ? (int) $get('academic_year_id') : null,
                    ))
                    ->placeholder('Pilih Semester')
                    ->afterStateUpdated(function (callable $set) {
                        $set('class_id', null);
                        $this->resetTable();
                    }),
                Select::make('class_id')
                    ->label('Kelas')
                    ->searchable()
                    ->preload()
                    ->live()
                    ->options(function (callable $get) {
                        $query = Classes::query();
                        $user = auth()->user();

                        if (! $user?->hasRole('admin')) {
                            $classIds = $user?->homeroomTeachers()->pluck('class_id')->all() ?? [];
                        } else {
                            $classIds = null;
                        }

                        $academicYearId = filled($get('academic_year_id')) ? (int) $get('academic_year_id') : null;

                        return ReferenceDataCache::classOptions($academicYearId, $classIds);
                    })
                    ->placeholder('Pilih Kelas')
                    ->afterStateUpdated(fn () => $this->resetTable()),
                CheckboxList::make('sections')
                    ->label('Bagian yang Dicetak')
                    ->options([
                        'cover' => 'Cover (Halaman 1)',
                        'identitas' => 'Identitas Sekolah (Halaman 2)',
                        'biodata' => 'Biodata Peserta Didik (Halaman 3)',
                        'nilai' => 'Nilai Akademik (Halaman 4+)',
                    ])
                    ->required()
                    ->rules(['array', 'min:1'])
                    ->columns(2)
                    ->columnSpanFull()
                    ->default(['cover', 'identitas', 'biodata', 'nilai'])
                    ->live(),
                DatePicker::make('print_date')
                    ->label('Tanggal Cetak')
                    ->default(now()->format('Y-m-d'))
                    ->required()
                    ->rules(['date'])
                    ->live(),
            ])
            ->columns(['default' => 1, 'md' => 3])
            ->statePath('filters');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                ClassLearner::query()
                    ->select(['id', 'learner_id', 'class_id', 'academic_year_id'])
                    ->with('learner:id,name,report_number,nis,nisn')
                    ->when(
                        $this->filters['academic_year_id'] ?? null,
                        fn (Builder $q, $v) => $q->where('academic_year_id', $v)
                    )
                    ->when(
                        $this->filters['class_id'] ?? null,
                        fn (Builder $q, $v) => $q->where('class_id', $v)
                    )
                    ->when(
                        ! auth()->user()?->hasRole('admin'),
                        fn (Builder $q) => $q->whereIn(
                            'class_id',
                            auth()->user()?->homeroomTeachers()->pluck('class_id') ?? []
                        )
                    )
            )
            ->columns([
                TextColumn::make('learner.report_number')->label('Nomor Rapor')->searchable()->sortable()->alignCenter()->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('learner.nis')->label('NIS')->searchable()->sortable()->alignCenter()->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('learner.nisn')->label('NISN')->searchable()->sortable()->alignCenter()->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('learner.name')->label('Nama')->searchable()->sortable(),
            ])
            ->recordUrl(null)
            ->actions([
                TableAction::make('preview')
                    ->label('Preview')
                    ->icon('heroicon-o-eye')
                    ->button()
                    ->size('sm')
                    ->color('gray')
                    ->outlined()
                    ->modalWidth('7xl')
                    ->modalHeading(fn (ClassLearner $record): string => 'Preview Rapor - '.$record->learner->name)
                    ->mountUsing(function (TableAction $action): void {
                        if (! $this->isPrintFilterValid()) {
                            $this->notifyIncompletePrintFilters();
                            $action->cancel();
                        }
                    })
                    ->modalContent(fn (ClassLearner $record): View => view(
                        'filament.pages.actions.preview-rapor',
                        ['pdfUrl' => $this->getPdfUrl($record, true)],
                    ))
                    ->modalContentFooter(fn (ClassLearner $record): View => view(
                        'filament.pages.actions.preview-rapor-footer',
                        ['downloadUrl' => $this->getPdfUrl($record, false)],
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->disabled(fn (): bool => ! $this->isPrintFilterValid())
                    ->tooltip(fn (): ?string => $this->isPrintFilterValid() ? null : $this->getIncompletePrintFiltersMessage()),
                TableAction::make('cetak')
                    ->label('Unduh PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->button()
                    ->size('sm')
                    ->color('success')
                    ->outlined()
                    ->url(fn (ClassLearner $record): string => $this->getPdfUrl($record, false))
                    ->disabled(fn (): bool => ! $this->isPrintFilterValid())
                    ->tooltip(fn (): ?string => $this->isPrintFilterValid() ? null : $this->getIncompletePrintFiltersMessage()),
            ])
            ->bulkActions([
                BulkAction::make('cetakTerpilih')
                    ->label('Cetak Terpilih')
                    ->icon('heroicon-o-printer')
                    ->color('primary')
                    ->disabled(fn (): bool => ! $this->isPrintFilterValid())
                    ->tooltip(fn (): ?string => $this->isPrintFilterValid() ? null : $this->getIncompletePrintFiltersMessage())
                    ->action(fn (Collection $records) => $this->cetakMassal($records)),
            ]);
    }

    protected function isPrintFilterValid(): bool
    {
        $sections = $this->filters['sections'] ?? null;

        return filled($this->filters['academic_year_id'] ?? null)
            && filled($this->filters['semester_id'] ?? null)
            && is_array($sections)
            && count($sections) > 0
            && filled($this->filters['print_date'] ?? null);
    }

    protected function getIncompletePrintFiltersMessage(): string
    {
        return 'Centang minimal 1 Bagian yang Dicetak dan isi Tanggal Cetak terlebih dahulu.';
    }

    protected function notifyIncompletePrintFilters(): void
    {
        Notification::make()
            ->danger()
            ->title('Filter belum lengkap')
            ->body('Pilih minimal 1 Bagian yang Dicetak dan isi Tanggal Cetak terlebih dahulu.')
            ->send();
    }

    protected function getPdfUrl(ClassLearner $record, bool $preview): string
    {
        $parameters = [
            'classLearner' => $record->getKey(),
            'academic_year_id' => $this->filters['academic_year_id'] ?? null,
            'semester_id' => $this->filters['semester_id'] ?? null,
            'sections' => $this->filters['sections'] ?? [],
            'print_date' => $this->filters['print_date'] ?? null,
        ];

        if ($preview) {
            $parameters['preview'] = 1;
        }

        return route('report-card.pdf', $parameters);
    }

    public function cetakPerorangan(ClassLearner $record): mixed
    {
        $academicYearId = filled($this->filters['academic_year_id'] ?? null)
            ? (int) $this->filters['academic_year_id']
            : null;

        $this->authorizeTutorPrintScope(
            [$record->learner_id],
            $academicYearId,
            [(int) $record->class_id],
        );

        if (! $this->isPrintFilterValid()) {
            $this->notifyIncompletePrintFilters();

            return null;
        }

        $this->form->getState();

        $sections = $this->filters['sections'];
        $academicYearId = (int) $this->filters['academic_year_id'];
        $semesterId = (int) $this->filters['semester_id'];
        $printDate = $this->filters['print_date'];

        try {
            return app(ReportCardService::class)->generatePdf(
                $record->learner_id,
                $academicYearId,
                $semesterId,
                $sections,
                $printDate,
            );
        } catch (\Throwable $exception) {
            report($exception);

            Notification::make()
                ->warning()
                ->title('Cetak rapor gagal')
                ->body($exception instanceof \RuntimeException ? $exception->getMessage() : 'Terjadi kesalahan saat menghasilkan PDF rapor. Pastikan Chrome/Puppeteer tersedia.')
                ->persistent()
                ->send();

            return null;
        }
    }

    public function cetakMassal(Collection $records): mixed
    {
        $learnerIds = $records->pluck('learner_id')->values()->toArray();
        $recordClassIds = $records->pluck('class_id')->filter()->values()->all();
        $academicYearId = filled($this->filters['academic_year_id'] ?? null)
            ? (int) $this->filters['academic_year_id']
            : null;

        $this->authorizeTutorPrintScope(
            $learnerIds,
            $academicYearId,
            $recordClassIds,
        );

        if (! $this->isPrintFilterValid()) {
            $this->notifyIncompletePrintFilters();

            return null;
        }

        $this->form->getState();

        $sections = $this->filters['sections'];
        $academicYearId = (int) $this->filters['academic_year_id'];
        $semesterId = (int) $this->filters['semester_id'];
        $printDate = $this->filters['print_date'];

        if (count($learnerIds) === 0) {
            Notification::make()
                ->warning()
                ->title('Tidak ada peserta dipilih')
                ->send();

            return null;
        }

        try {
            if (count($learnerIds) === 1) {
                $record = $records->first();

                return app(ReportCardService::class)->generatePdf(
                    $record->learner_id,
                    $academicYearId,
                    $semesterId,
                    $sections,
                    $printDate,
                );
            }

            return app(ReportCardService::class)->generateZip(
                $learnerIds,
                $academicYearId,
                $semesterId,
                $sections,
                $printDate,
            );
        } catch (\Throwable $exception) {
            report($exception);

            Notification::make()
                ->warning()
                ->title('Cetak rapor gagal')
                ->body($exception instanceof \RuntimeException ? $exception->getMessage() : 'Terjadi kesalahan saat menghasilkan arsip PDF rapor. Pastikan Chrome/Puppeteer tersedia.')
                ->persistent()
                ->send();

            return null;
        }
    }

    /**
     * Pastikan non-admin hanya mencetak rapor siswa dalam kelas binaan miliknya.
     *
     * @param  array<int, int|string>  $learnerIds
     * @param  array<int, int|string>  $recordClassIds
     */
    protected function authorizeTutorPrintScope(array $learnerIds, ?int $academicYearId, array $recordClassIds = []): void
    {
        $user = auth()->user();

        if ($user?->hasRole('admin')) {
            return;
        }

        $homeroomClassIds = $user?->homeroomTeachers()
            ->pluck('class_id')
            ->map(fn ($id): int => (int) $id)
            ->all() ?? [];

        abort_if($homeroomClassIds === [], 403);

        if ($recordClassIds !== []) {
            $normalizedRecordClassIds = array_values(array_unique(array_map('intval', $recordClassIds)));
            abort_unless(array_diff($normalizedRecordClassIds, $homeroomClassIds) === [], 403);
        }

        $selectedClassId = $this->filters['class_id'] ?? null;

        if (filled($selectedClassId)) {
            abort_unless(in_array((int) $selectedClassId, $homeroomClassIds, true), 403);
        }

        $uniqueLearnerIds = array_values(array_unique(array_map('intval', $learnerIds)));

        if ($uniqueLearnerIds !== [] && $academicYearId !== null) {
            $authorizedCount = ClassLearner::whereIn('learner_id', $uniqueLearnerIds)
                ->where('academic_year_id', $academicYearId)
                ->whereIn('class_id', $homeroomClassIds)
                ->distinct('learner_id')
                ->count('learner_id');

            abort_unless($authorizedCount === count($uniqueLearnerIds), 403);
        }
    }
}
