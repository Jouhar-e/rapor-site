<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\LoadsXlsxRows;
use App\Filament\Concerns\ScopesImportClass;
use App\Filament\Resources\LearnerExtracurriculars\LearnerExtracurricularResource;
use App\Models\Extracurricular;
use App\Models\ImportHistory;
use App\Services\ImportService;
use App\Support\ReferenceDataCache;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class ImportExtracurricular extends Page implements HasTable
{
    use InteractsWithTable;
    use LoadsXlsxRows;
    use ScopesImportClass;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Impor Nilai Ekstrakurikuler';

    protected ?string $heading = 'Impor Nilai Ekstrakurikuler';

    public static function canAccess(): bool
    {
        return auth()->user()->can('import.extracurricular');
    }

    protected string $view = 'filament.pages.import-extracurricular';

    public ?array $data = [];

    public ?array $previewData = null;

    public ?array $columnMap = [];

    public ?array $importResult = null;

    public int $step = 1;

    public int $previewKey = 0;

    public function mount(): void
    {
        $this->initializeClassSelection();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)
                    ->schema([
                        Select::make('academic_year_id')
                            ->label('Tahun Ajaran')
                            ->options(fn (): array => ReferenceDataCache::academicYearOptions())
                            ->default(fn (): ?int => ReferenceDataCache::activeAcademicYear()['id'] ?? null)
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set): void {
                                $activeSemester = filled($state)
                                    ? ReferenceDataCache::activeSemesterForYear((int) $state)
                                    : null;
                                $set('semester_id', $activeSemester['id'] ?? null);
                            })
                            ->required(),
                        Select::make('semester_id')
                            ->label('Semester')
                            ->options(fn (callable $get): array => ReferenceDataCache::semesterOptions(
                                filled($get('academic_year_id')) ? (int) $get('academic_year_id') : null,
                            ))
                            ->default(function (): ?int {
                                $activeYear = ReferenceDataCache::activeAcademicYear();

                                return $activeYear
                                    ? (ReferenceDataCache::activeSemesterForYear((int) $activeYear['id'])['id'] ?? null)
                                    : null;
                            })
                            ->live()
                            ->required(),
                        Select::make('class_id')
                            ->label('Kelas')
                            ->options(fn (): array => $this->getAccessibleClassOptions())
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required(),
                        Select::make('extracurricular_id')
                            ->label('Ekstrakurikuler')
                            ->options(Extracurricular::orderBy('name')->pluck('name', 'id'))
                            ->required(),
                    ]),
                FileUpload::make('file')
                    ->label('File Excel (.xlsx)')
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    ])
                    ->maxSize(2048)
                    ->storeFiles(false)
                    ->required(),
            ])
            ->statePath('data');
    }

    public function preview(): void
    {
        $this->validate();

        $state = $this->form->getState();
        $file = $state['file'] ?? null;

        if (! $file) {
            return;
        }

        if (! $this->hasAccessToClass($state['class_id'] ?? null)) {
            $this->addError('data.class_id', 'Anda tidak memiliki akses ke kelas yang dipilih.');

            return;
        }

        $this->previewXlsx($file, $state);
    }

    protected function previewXlsx($file, array $state): void
    {
        $rows = $this->loadXlsxRows($file->getRealPath());

        if ($rows === null) {
            return;
        }

        if (empty($rows)) {
            $this->addError('data.file', 'File Excel kosong.');

            return;
        }

        $headers = array_map('strval', array_map('trim', $rows[0]));
        array_shift($rows);

        $hasIdentity = in_array('learner_id', $headers)
            || ! empty(array_intersect(['nis', 'nisn'], $headers))
            || empty(array_diff(['name', 'birth_date', 'mother_name'], $headers));

        if (! $hasIdentity) {
            $this->addError('data.file', 'Header harus memuat nis atau nisn, atau kombinasi name + birth_date + mother_name.');

            return;
        }

        $headerCount = count($headers);
        $records = [];

        foreach ($rows as $row) {
            if (count($row) < $headerCount) {
                $row = array_pad($row, $headerCount, null);
            }
            $record = array_combine($headers, array_slice($row, 0, $headerCount));
            $record = array_map(fn ($v) => $v !== null ? trim((string) $v) : '', $record);
            if (! empty($record['nis']) || ! empty($record['nisn']) || ! empty($record['name'])) {
                $records[] = $record;
            }
        }

        $this->finalizePreview($records, $headers, $state);
    }

    protected function finalizePreview(array $records, array $headers, array $state): void
    {
        $this->previewData = array_slice($records, 0, 10);
        $this->previewKey++;

        session([
            'import_extracurricular_data' => $records,
            'import_extracurricular_headers' => $headers,
            'import_extracurricular_academic_year_id' => $state['academic_year_id'],
            'import_extracurricular_semester_id' => $state['semester_id'],
            'import_extracurricular_class_id' => $state['class_id'],
            'import_extracurricular_extracurricular_id' => $state['extracurricular_id'],
        ]);

        $this->columnMap = array_combine($headers, $headers);

        $this->step = 2;
    }

    public function executeImport(): void
    {
        $records = session('import_extracurricular_data', []);
        $academicYearId = session('import_extracurricular_academic_year_id');
        $semesterId = session('import_extracurricular_semester_id');
        $classId = session('import_extracurricular_class_id');
        $extracurricularId = session('import_extracurricular_extracurricular_id');

        if (empty($records) || ! $academicYearId || ! $semesterId || ! $classId || ! $extracurricularId) {
            $this->notifyImportSessionExpired();

            return;
        }

        abort_unless($this->hasAccessToClass($classId), 403);

        $mapped = [];

        foreach ($records as $row) {
            $mapped[] = [
                'learner_id' => $row['learner_id'] ?? null,
                'nis' => $row['nis'] ?? '',
                'nisn' => $row['nisn'] ?? '',
                'name' => $row['name'] ?? '',
                'birth_date' => $row['birth_date'] ?? '',
                'mother_name' => $row['mother_name'] ?? '',
                'class_id' => $classId,
                'extracurricular_id' => $extracurricularId,
                'academic_year_id' => $academicYearId,
                'semester_id' => $semesterId,
                'predicate' => $row['grade'] ?? '',
                'description' => $row['description'] ?? $row['notes'] ?? '',
            ];
        }

        $service = app(ImportService::class);
        $result = $service->importExtracurriculars($mapped, (int) $classId);

        $history = ImportHistory::create([
            'type' => 'extracurricular',
            'file_name' => $this->form->getState()['file']?->getClientOriginalName() ?? '',
            'total_rows' => $result->total(),
            'imported' => $result->imported,
            'updated' => $result->updated,
            'skipped' => $result->skipped,
            'errors' => $result->errors,
            'created_by' => Auth::id(),
        ]);

        $this->importResult = [
            'history_id' => $history->id,
            'success' => $result->success,
            'imported' => $result->imported,
            'updated' => $result->updated,
            'skipped' => $result->skipped,
            'errors' => $result->errors,
            'total' => $result->total(),
        ];

        session()->forget([
            'import_extracurricular_data', 'import_extracurricular_headers',
            'import_extracurricular_academic_year_id', 'import_extracurricular_semester_id',
            'import_extracurricular_class_id', 'import_extracurricular_extracurricular_id',
        ]);
        $this->step = 3;
    }

    public function resetImport(): void
    {
        $this->previewData = null;
        $this->columnMap = [];
        $this->importResult = null;
        $this->step = 1;
        $this->initializeClassSelection();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(ImportHistory::query()->where('type', 'extracurricular'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('file_name')
                    ->label('File')
                    ->searchable(),
                TextColumn::make('total_rows')
                    ->label('Total')
                    ->alignCenter(),
                TextColumn::make('imported')
                    ->label('Baru')
                    ->badge()
                    ->color('success')
                    ->alignCenter(),
                TextColumn::make('updated')
                    ->label('Diperbarui')
                    ->badge()
                    ->color('info')
                    ->alignCenter(),
                TextColumn::make('skipped')
                    ->label('Dilewati')
                    ->badge()
                    ->color('warning')
                    ->alignCenter(),
                TextColumn::make('errors')
                    ->label('Gagal')
                    ->state(fn (ImportHistory $record): int => count($record->errors ?? []))
                    ->badge()
                    ->color(fn (ImportHistory $record): string => count($record->errors ?? []) > 0 ? 'danger' : 'gray')
                    ->alignCenter(),
                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->actions([
                Action::make('unduh_error')->outlined()
                    ->label('Unduh Rincian Kesalahan')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->url(fn (ImportHistory $record): string => route('import.errors', $record))
                    ->visible(fn (ImportHistory $record): bool => ! empty($record->errors)),
            ]);
    }

    public function getBreadcrumbs(): array
    {
        return [
            LearnerExtracurricularResource::getUrl('manage') => 'Nilai Ekstrakurikuler',
            'Impor Nilai Ekstrakurikuler',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadTemplate')->outlined()
                ->label('Unduh Template Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->url(fn (): string => route('extracurricular.template', [
                    'class' => filled($this->data['class_id'] ?? null) ? (int) $this->data['class_id'] : null,
                ])),
            Action::make('back')->outlined()
                ->label('Kembali ke Input Nilai Ekstrakurikuler')
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => LearnerExtracurricularResource::getUrl('manage'))
                ->color('gray'),
        ];
    }
}
