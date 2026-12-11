<?php

namespace App\Filament\Resources\Learners;

use App\Filament\Resources\Learners\Pages\LearnerProfile;
use App\Filament\Resources\Learners\Pages\ManageLearners;
use App\Models\Classes;
use App\Models\Learner;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class LearnerResource extends Resource
{
    protected static ?string $model = Learner::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return 'Peserta Didik';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Peserta Didik';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('nis')
                    ->label('NIS')
                    ->nullable()
                    ->live()
                    ->unique(ignoreRecord: true)
                    ->helperText('Boleh kosong. Jika NIS dan NISN kosong, isi tanggal lahir dan nama ibu.'),
                TextInput::make('nisn')
                    ->label('NISN')
                    ->nullable()
                    ->live()
                    ->unique(ignoreRecord: true),
                TextInput::make('name')
                    ->label('Nama Lengkap')
                    ->required()
                    ->maxLength(255),
                Select::make('gender')
                    ->label('Jenis Kelamin')
                    ->options([
                        'L' => 'Laki-laki',
                        'P' => 'Perempuan',
                    ])
                    ->required(),
                TextInput::make('birth_place')
                    ->label('Tempat Lahir')
                    ->maxLength(255),
                DatePicker::make('birth_date')
                    ->label('Tanggal Lahir')
                    ->required(fn (Get $get): bool => blank($get('nis')) && blank($get('nisn'))),
                Textarea::make('address')
                    ->label('Alamat')
                    ->rows(3)
                    ->columnSpanFull(),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'aktif' => 'Aktif',
                        'lulus' => 'Lulus',
                        'keluar' => 'Keluar',
                        'pindah' => 'Pindah',
                    ])
                    ->required()
                    ->default('aktif'),
                Section::make('Data Tambahan')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('religion')
                            ->label('Agama')
                            ->options([
                                'Islam' => 'Islam',
                                'Kristen' => 'Kristen',
                                'Katolik' => 'Katolik',
                                'Hindu' => 'Hindu',
                                'Buddha' => 'Buddha',
                                'Konghucu' => 'Konghucu',
                            ]),
                        TextInput::make('child_order')
                            ->label('Anak Ke')
                            ->numeric()
                            ->minValue(1),
                        TextInput::make('phone')
                            ->label('Telepon')
                            ->tel()
                            ->maxLength(255),
                        DatePicker::make('admission_date')
                            ->label('Tanggal Diterima'),
                        TextInput::make('admission_class')
                            ->label('Kelas Awal')
                            ->maxLength(255),
                        Select::make('admission_status')
                            ->label('Status Masuk')
                            ->options([
                                'baru' => 'Baru',
                                'pindahan' => 'Pindahan',
                            ]),
                        TextInput::make('father_name')
                            ->label('Nama Ayah')
                            ->maxLength(255),
                        TextInput::make('father_job')
                            ->label('Pekerjaan Ayah')
                            ->maxLength(255),
                        TextInput::make('mother_name')
                            ->label('Nama Ibu')
                            ->maxLength(255)
                            ->required(fn (Get $get): bool => blank($get('nis')) && blank($get('nisn'))),
                        TextInput::make('mother_job')
                            ->label('Pekerjaan Ibu')
                            ->maxLength(255),
                        TextInput::make('guardian_name')
                            ->label('Nama Wali')
                            ->maxLength(255),
                        TextInput::make('guardian_job')
                            ->label('Pekerjaan Wali')
                            ->maxLength(255),
                        TextInput::make('report_number')
                            ->label('Nomor Rapor')
                            ->maxLength(255),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'activeClassLearner.classes',
                'activeClassLearner.academicYear',
            ]))
            ->columns([
                TextColumn::make('kelas')
                    ->label('Kelas')
                    ->getStateUsing(fn (Model $record): string => $record->currentClass?->name ?? '-'),
                TextColumn::make('tahun_ajaran')
                    ->label('Tahun Ajaran')
                    ->getStateUsing(fn (Model $record): string => $record->activeClassLearner?->academicYear?->name ?? '-'),
                TextColumn::make('nis')
                    ->label('NIS')
                    ->searchable()
                    ->sortable()
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('nisn')
                    ->label('NISN')
                    ->searchable()
                    ->sortable()
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('gender')
                    ->label('L/P')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('birth_place')
                    ->label('Tempat Lahir')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('birth_date')
                    ->label('Tgl Lahir')
                    ->date()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label('Telepon')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'aktif' => 'success',
                        'lulus' => 'warning',
                        'keluar' => 'danger',
                        'pindah' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'aktif' => 'Aktif',
                        'lulus' => 'Lulus',
                        'keluar' => 'Keluar',
                        'pindah' => 'Pindah',
                        default => $state,
                    })
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('class_id')
                    ->label('Kelas')
                    ->options(fn () => Classes::pluck('name', 'id'))
                    ->query(fn ($query, array $state) => $query->when(
                        filled($state['value'] ?? null),
                        fn ($q) => $q->whereHas('classLearners', fn ($q) => $q->where('class_id', $state['value']))
                    )),
            ])
            ->recordActions([
                ViewAction::make()->label('Profil')->color('gray')->outlined()->button()->icon('heroicon-o-eye')
                    ->url(fn (Model $record): string => route('filament.admin.resources.learners.profile', $record)),
                EditAction::make()->color('gray')->outlined()->iconButton()->icon('heroicon-o-pencil-square'),
                DeleteAction::make()->color('danger')->outlined()->iconButton()->icon('heroicon-o-trash')
                    ->before(function (DeleteAction $action, Learner $record) {
                        if ($record->grades()->count() > 0) {
                            Notification::make()
                                ->warning()
                                ->title('Tidak dapat menghapus')
                                ->body('Peserta didik ini masih memiliki nilai terkait.')
                                ->persistent()
                                ->send();
                            $action->halt();
                        } elseif ($record->attendances()->count() > 0) {
                            Notification::make()
                                ->warning()
                                ->title('Tidak dapat menghapus')
                                ->body('Peserta didik ini masih memiliki presensi terkait.')
                                ->persistent()
                                ->send();
                            $action->halt();
                        } elseif ($record->classLearners()->count() > 0) {
                            Notification::make()
                                ->warning()
                                ->title('Tidak dapat menghapus')
                                ->body('Peserta didik ini masih memiliki penempatan kelas terkait.')
                                ->persistent()
                                ->send();
                            $action->halt();
                        } elseif ($record->homeroomNotes()->count() > 0) {
                            Notification::make()
                                ->warning()
                                ->title('Tidak dapat menghapus')
                                ->body('Peserta didik ini masih memiliki catatan wali kelas terkait.')
                                ->persistent()
                                ->send();
                            $action->halt();
                        } elseif ($record->learnerExtracurriculars()->count() > 0) {
                            Notification::make()
                                ->warning()
                                ->title('Tidak dapat menghapus')
                                ->body('Peserta didik ini masih memiliki ekstrakurikuler terkait.')
                                ->persistent()
                                ->send();
                            $action->halt();
                        }
                    }),
            ])
            ->emptyStateHeading('Belum ada warga belajar')
            ->emptyStateDescription('Belum ada warga belajar. Gunakan tombol Buat atau Impor di atas untuk menambahkan peserta didik.')
            ->emptyStateIcon('heroicon-o-user-group')
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->color('danger')->icon('heroicon-o-trash')
                        ->before(function (DeleteBulkAction $action, $records) {
                            foreach ($records as $record) {
                                if ($record->classLearners()->count() > 0 || $record->grades()->count() > 0 || $record->attendances()->count() > 0 || $record->learnerExtracurriculars()->count() > 0) {
                                    Notification::make()
                                        ->warning()
                                        ->title('Tidak dapat menghapus')
                                        ->body('Beberapa peserta didik masih memiliki data terkait.')
                                        ->persistent()
                                        ->send();
                                    $action->halt();

                                    return;
                                }
                            }
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLearners::route('/'),
            'profile' => LearnerProfile::route('/{record}/profile'),
        ];
    }
}
