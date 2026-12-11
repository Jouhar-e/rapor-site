<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\LoadsXlsxRows;
use App\Filament\Resources\Tutors\TutorResource;
use App\Models\ImportHistory;
use App\Services\ExcelService;
use App\Services\ImportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportTutor extends Page implements HasTable
{
    use InteractsWithTable;
    use LoadsXlsxRows;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Impor Tutor';

    protected ?string $heading = 'Impor Tutor';

    protected string $view = 'filament.pages.import-tutor';

    public static function canAccess(): bool
    {
        return auth()->user()->can('import.tutor');
    }

    public ?array $data = [];

    public ?array $previewData = null;

    public ?array $columnMap = [];

    public ?array $importResult = null;

    public ?int $importHistoryId = null;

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

        $required = ['name', 'email'];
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
            if (! empty($record['nip']) || ! empty($record['name'])) {
                $records[] = $record;
            }
        }

        $this->previewData = array_slice($records, 0, 10);
        $this->columnMap = array_combine($headers, $headers);
        $this->previewKey++;

        session(['import_tutor_data' => $records]);
        session(['import_tutor_headers' => $headers]);

        $this->step = 2;
    }

    public function executeImport(): void
    {
        $records = session('import_tutor_data', []);
        $headers = session('import_tutor_headers', []);

        if (empty($records)) {
            $this->notifyImportSessionExpired();

            return;
        }

        $mapped = [];
        foreach ($records as $row) {
            $mapped[] = [
                'nip' => filled($row['nip'] ?? null) ? trim((string) $row['nip']) : null,
                'name' => $row['name'] ?? '',
                'gender' => $row['gender'] ?? 'L',
                'birth_place' => $row['birth_place'] ?? '',
                'birth_date' => $row['birth_date'] ?? null,
                'address' => $row['address'] ?? '',
                'phone' => $row['phone'] ?? '',
                'email' => $row['email'] ?? '',
                'is_active' => filter_var($row['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true,
                'password' => filled($row['password'] ?? null) ? $row['password'] : null,
            ];
        }

        $service = app(ImportService::class);
        $result = $service->importTutors($mapped);

        $history = ImportHistory::create([
            'type' => 'tutor',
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

        session()->forget(['import_tutor_data', 'import_tutor_headers']);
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
            ->query(ImportHistory::query()->where('type', 'tutor'))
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

    public function downloadTemplate(): StreamedResponse
    {
        return app(ExcelService::class)->downloadTutorTemplate();
    }

    public function getBreadcrumbs(): array
    {
        return [
            TutorResource::getUrl('index') => 'Tutor',
            'Impor Tutor',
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
                ->label('Kembali ke Data Tutor')
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => TutorResource::getUrl('index'))
                ->color('gray'),
        ];
    }
}
