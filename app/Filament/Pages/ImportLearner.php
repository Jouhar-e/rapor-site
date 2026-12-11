<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\LoadsXlsxRows;
use App\Filament\Resources\Learners\LearnerResource;
use App\Models\ImportHistory;
use App\Models\Program;
use App\Services\ExcelService;
use App\Services\ImportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportLearner extends Page implements HasTable
{
    use InteractsWithTable;
    use LoadsXlsxRows;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Impor Peserta Didik';

    protected ?string $heading = 'Impor Peserta Didik';

    protected string $view = 'filament.pages.import-learner';

    public static function canAccess(): bool
    {
        return auth()->user()->can('import.learner');
    }

    public ?array $data = [];

    public ?array $previewData = null;

    public ?array $columnMap = [];

    public ?array $importResult = null;

    public int $step = 1;

    public int $previewKey = 0;

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('file')
                    ->label('File Excel (.xlsx)')
                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                    ->maxSize(2048)
                    ->storeFiles(false)
                    ->required(),
                Radio::make('mode')
                    ->label('Siswa yang sudah ada')
                    ->options([
                        ImportService::MODE_SKIP => 'Lewati, jangan ubah data lama (default)',
                        ImportService::MODE_UPDATE => 'Perbarui data lama dengan data dari file',
                    ])
                    ->default(ImportService::MODE_SKIP)
                    ->helperText('Pencocokan: NISN → NIS → nama + tanggal lahir. Nama ibu dipakai hanya jika nama dan tanggal lahir cocok dengan lebih dari satu siswa. Sel yang kosong atau berisi "-" tidak menimpa data lama saat mode perbarui.'),
            ])
            ->statePath('data');
    }

    public function preview(): void
    {
        $this->validate();

        $file = $this->form->getState()['file'] ?? null;

        if (! $file) {
            return;
        }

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

        $required = ['name', 'gender', 'birth_place', 'address', 'status', 'religion', 'child_order', 'phone', 'admission_date', 'admission_class', 'admission_status', 'father_name', 'father_job', 'mother_job', 'guardian_name', 'guardian_job', 'report_number'];

        $hasIdentity = ! empty(array_intersect(['nis', 'nisn'], $headers))
            || empty(array_diff(['name', 'birth_date'], $headers));

        if (! $hasIdentity) {
            $this->addError('data.file', 'Header harus memuat nis atau nisn, atau kombinasi name + birth_date.');

            return;
        }

        $missing = array_diff($required, $headers);
        if (! empty($missing)) {
            $this->addError('data.file', 'Kolom wajib tidak ditemukan: '.implode(', ', $missing));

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

        $this->previewData = array_slice($records, 0, 10);
        $this->columnMap = array_combine($headers, $headers);
        $this->previewKey++;

        session(['import_learner_data' => $records]);
        session(['import_learner_headers' => $headers]);

        $this->step = 2;
    }

    public function executeImport(): void
    {
        $records = session('import_learner_data', []);
        $headers = session('import_learner_headers', []);
        $hasProgramId = in_array('program_id', $headers);

        if (empty($records)) {
            $this->notifyImportSessionExpired();

            return;
        }

        if (! $hasProgramId) {
            $defaultProgram = Program::where('is_active', true)->first();

            if (! $defaultProgram) {
                Notification::make()
                    ->danger()
                    ->title('Impor gagal')
                    ->body('Tidak ada program aktif. Tambahkan data program terlebih dahulu.')
                    ->send();

                return;
            }
        }

        $mapped = [];
        foreach ($records as $row) {
            $mapped[] = [
                'program_id' => $hasProgramId ? ($row['program_id'] ?? $defaultProgram->id) : $defaultProgram->id,
                'nis' => $row['nis'] ?? '',
                'nisn' => $row['nisn'] ?? '',
                'name' => $row['name'] ?? '',
                'gender' => $row['gender'] ?? '',
                'birth_place' => $row['birth_place'] ?? '',
                'birth_date' => $row['birth_date'] ?? '',
                'address' => $row['address'] ?? '',
                'status' => $row['status'] ?? '',
                'religion' => $row['religion'] ?? null,
                'child_order' => $row['child_order'] ?? null,
                'phone' => $row['phone'] ?? null,
                'admission_date' => $row['admission_date'] ?? null,
                'admission_class' => $row['admission_class'] ?? null,
                'admission_status' => $row['admission_status'] ?? null,
                'father_name' => $row['father_name'] ?? null,
                'father_job' => $row['father_job'] ?? null,
                'mother_name' => $row['mother_name'] ?? null,
                'mother_job' => $row['mother_job'] ?? null,
                'guardian_name' => $row['guardian_name'] ?? null,
                'guardian_job' => $row['guardian_job'] ?? null,
                'report_number' => $row['report_number'] ?? null,
            ];
        }

        $mode = $this->form->getState()['mode'] ?? ImportService::MODE_SKIP;
        $service = app(ImportService::class);
        $result = $service->importLearners($mapped, $mode);

        $history = ImportHistory::create([
            'type' => 'learner',
            'file_name' => $this->form->getState()['file']?->getClientOriginalName() ?? '',
            'mode' => $mode,
            'total_rows' => $result->total(),
            'imported' => $result->imported,
            'updated' => $result->updated,
            'skipped' => $result->skipped,
            'errors' => $result->errors,
            'created_by' => Auth::id(),
        ]);

        $this->importResult = [
            'success' => $result->success,
            'history_id' => $history->id,
            'mode' => $mode,
            'imported' => $result->imported,
            'updated' => $result->updated,
            'skipped' => $result->skipped,
            'errors' => $result->errors,
            'total' => $result->total(),
        ];

        session()->forget(['import_learner_data', 'import_learner_headers']);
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
            ->query(ImportHistory::query()->where('type', 'learner'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('file_name')
                    ->label('File')
                    ->searchable(),
                TextColumn::make('mode')
                    ->label('Mode')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        ImportService::MODE_SKIP => 'Lewati',
                        ImportService::MODE_UPDATE => 'Perbarui',
                        default => 'Lama',
                    })
                    ->badge()
                    ->color(fn (?string $state): string => $state === ImportService::MODE_UPDATE ? 'info' : 'gray'),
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

    public function downloadTemplate(): StreamedResponse
    {
        return app(ExcelService::class)->downloadLearnerTemplate();
    }

    public function getBreadcrumbs(): array
    {
        return [
            LearnerResource::getUrl('index') => 'Peserta Didik',
            'Impor Peserta Didik',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadTemplate')->outlined()
                ->label('Unduh Template Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->action('downloadTemplate')
                ->color('success'),
            Action::make('back')->outlined()
                ->label('Kembali ke Data Peserta Didik')
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => LearnerResource::getUrl('index'))
                ->color('gray'),
        ];
    }
}
