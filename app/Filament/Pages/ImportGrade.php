<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\LoadsXlsxRows;
use App\Filament\Resources\Grades\GradeResource;
use App\Models\Classes;
use App\Models\HomeroomTeacher;
use App\Models\ImportHistory;
use App\Models\Subject;
use App\Services\ImportService;
use App\Support\ReferenceDataCache;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class ImportGrade extends Page implements HasTable
{
    use InteractsWithTable;
    use LoadsXlsxRows;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Impor Nilai';

    protected ?string $heading = 'Impor Nilai';

    protected string $view = 'filament.pages.import-grade';

    public static function canAccess(): bool
    {
        return auth()->user()->can('import.grade');
    }

    public ?array $data = [];

    public ?array $previewData = null;

    public ?array $columnMap = [];

    public ?array $importResult = null;

    public int $step = 1;

    public int $previewKey = 0;

    public function mount(): void
    {
        $user = Auth::user();
        $defaultClassId = null;

        if ($user && ! $user->hasRole('admin')) {
            $homeroomClassIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');

            if ($homeroomClassIds->count() === 1) {
                $defaultClassId = (int) $homeroomClassIds->first();
            }
        }

        $this->form->fill([
            'class_id' => $defaultClassId,
        ]);
    }

    /**
     * @return array<int|string, string>
     */
    protected function getAccessibleClassOptions(): array
    {
        $user = Auth::user();

        if (! $user) {
            return [];
        }

        if ($user->hasRole('admin')) {
            return Classes::where('status', 'aktif')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->toArray();
        }

        $homeroomClassIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');

        if ($homeroomClassIds->isEmpty()) {
            return [];
        }

        return Classes::where('status', 'aktif')
            ->whereIn('id', $homeroomClassIds)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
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
                            ->afterStateUpdated(function (Set $set): void {
                                $set('subject_id', null);
                            })
                            ->required(),
                        Select::make('subject_id')
                            ->label('Mata Pelajaran')
                            ->options(function (Get $get): array {
                                $classId = $get('class_id');

                                if (! filled($classId)) {
                                    return [];
                                }

                                $accessibleClassIds = array_map('intval', array_keys($this->getAccessibleClassOptions()));

                                if (! in_array((int) $classId, $accessibleClassIds, true)) {
                                    return [];
                                }

                                return Subject::where('class_id', (int) $classId)
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->toArray();
                            })
                            ->placeholder(fn (Get $get): string => filled($get('class_id')) ? 'Pilih mata pelajaran' : 'Pilih kelas terlebih dahulu')
                            ->searchable()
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

        $accessibleClassIds = array_map('intval', array_keys($this->getAccessibleClassOptions()));

        if (! in_array((int) ($state['class_id'] ?? 0), $accessibleClassIds, true)) {
            $this->addError('data.class_id', 'Anda tidak memiliki akses ke kelas yang dipilih.');

            return;
        }

        $subjectMatchesClass = Subject::where('id', $state['subject_id'])
            ->where('class_id', $state['class_id'])
            ->exists();

        if (! $subjectMatchesClass) {
            $this->addError('data.subject_id', 'Mata pelajaran tidak terdaftar pada kelas yang dipilih.');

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
            'import_grade_data' => $records,
            'import_grade_headers' => $headers,
            'import_grade_academic_year_id' => $state['academic_year_id'],
            'import_grade_semester_id' => $state['semester_id'],
            'import_grade_class_id' => $state['class_id'],
            'import_grade_subject_id' => $state['subject_id'],
        ]);

        $this->columnMap = array_combine($headers, $headers);

        $this->step = 2;
    }

    public function executeImport(): void
    {
        $records = session('import_grade_data', []);
        $academicYearId = session('import_grade_academic_year_id');
        $semesterId = session('import_grade_semester_id');
        $classId = session('import_grade_class_id');
        $subjectId = session('import_grade_subject_id');

        if (empty($records) || ! $academicYearId || ! $semesterId || ! $classId || ! $subjectId) {
            $this->notifyImportSessionExpired();

            return;
        }

        $accessibleClassIds = array_map('intval', array_keys($this->getAccessibleClassOptions()));
        abort_unless(in_array((int) $classId, $accessibleClassIds, true), 403);

        $mapped = [];

        foreach ($records as $row) {
            $toNull = fn ($v) => $v === '' || $v === null ? 0 : $v;

            $mapped[] = [
                'learner_id' => $row['learner_id'] ?? null,
                'nis' => $row['nis'] ?? '',
                'nisn' => $row['nisn'] ?? '',
                'name' => $row['name'] ?? '',
                'birth_date' => $row['birth_date'] ?? '',
                'mother_name' => $row['mother_name'] ?? '',
                'class_id' => $classId,
                'subject_id' => $subjectId,
                'academic_year_id' => $academicYearId,
                'semester_id' => $semesterId,
                'task_score' => $toNull($row['task_score'] ?? null),
                'pts_score' => $toNull($row['pts_score'] ?? null),
                'pas_score' => $toNull($row['pas_score'] ?? null),
                'practice_score' => $toNull($row['practice_score'] ?? null),
                'competency_description' => $row['competency_description'] ?? null,
            ];
        }

        $service = app(ImportService::class);
        $result = $service->importGrades($mapped, (int) $classId);

        $history = ImportHistory::create([
            'type' => 'grade',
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
            'import_grade_data', 'import_grade_headers',
            'import_grade_academic_year_id', 'import_grade_semester_id',
            'import_grade_class_id', 'import_grade_subject_id',
        ]);
        $this->step = 3;
    }

    public function resetImport(): void
    {
        $this->previewData = null;
        $this->columnMap = [];
        $this->importResult = null;
        $this->step = 1;
        $this->form->fill();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(ImportHistory::query()->where('type', 'grade'))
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
            GradeResource::getUrl('index') => 'Nilai',
            'Impor Nilai',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadTemplate')->outlined()
                ->label('Unduh Template Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->url(fn (): string => route('grade.template', [
                    'class' => filled($this->data['class_id'] ?? null) ? (int) $this->data['class_id'] : null,
                ])),
            Action::make('back')->outlined()
                ->label('Kembali ke Input Nilai')
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => GradeResource::getUrl('index'))
                ->color('gray'),
        ];
    }
}
