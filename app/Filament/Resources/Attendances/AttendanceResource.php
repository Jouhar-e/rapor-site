<?php

namespace App\Filament\Resources\Attendances;

use App\Filament\Resources\Attendances\Pages\ManageAttendancePivot;
use App\Filament\Resources\Attendances\Pages\ManageAttendances;
use App\Models\Attendance;
use App\Models\ClassLearner;
use App\Models\HomeroomTeacher;
use App\Models\Learner;
use App\Support\ReferenceDataCache;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AttendanceResource extends Resource
{
    protected static ?string $model = Attendance::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-check-circle';

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'id';

    public static function getModelLabel(): string
    {
        return 'Presensi';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Presensi';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('class_id')
                    ->label('Kelas')
                    ->options(fn (): array => static::getClassOptions())
                    ->default(fn (): ?int => static::getDefaultClassId())
                    ->dehydrated(false)
                    ->required()
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('learner_id', null))
                    ->afterStateHydrated(function (Set $set, ?Attendance $record): void {
                        if ($record === null || ! $record->learner_id || ! $record->academic_year_id) {
                            return;
                        }

                        $classId = ClassLearner::where('learner_id', $record->learner_id)
                            ->where('academic_year_id', $record->academic_year_id)
                            ->value('class_id');

                        if ($classId !== null) {
                            $set('class_id', $classId);
                        }
                    }),
                Select::make('learner_id')
                    ->label('Peserta Didik')
                    ->options(fn (Get $get): array => static::getLearnerOptions($get('class_id'), $get('academic_year_id')))
                    ->placeholder(fn (Get $get): string => blank($get('class_id')) ? 'Pilih kelas terlebih dahulu' : 'Pilih peserta didik')
                    ->searchable()
                    ->required(),
                Select::make('academic_year_id')
                    ->options(fn (): array => ReferenceDataCache::academicYearOptions())
                    ->default(fn (): ?int => ReferenceDataCache::activeAcademicYear()['id'] ?? null)
                    ->live()
                    ->afterStateUpdated(function (Set $set, $state): void {
                        $set('learner_id', null);
                        $activeSemester = filled($state)
                            ? ReferenceDataCache::activeSemesterForYear((int) $state)
                            : null;
                        $set('semester_id', $activeSemester['id'] ?? null);
                    })
                    ->required(),
                Select::make('semester_id')
                    ->options(fn (Get $get): array => ReferenceDataCache::semesterOptions(
                        filled($get('academic_year_id')) ? (int) $get('academic_year_id') : null,
                    ))
                    ->default(function (): ?int {
                        $activeYear = ReferenceDataCache::activeAcademicYear();

                        return $activeYear
                            ? (ReferenceDataCache::activeSemesterForYear((int) $activeYear['id'])['id'] ?? null)
                            : null;
                    })
                    ->required(),
                TextInput::make('sick')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->default(0),
                TextInput::make('permission')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->default(0),
                TextInput::make('absent')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->default(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(function (Builder $query) {
                $user = Filament::auth()->user();
                $query->with([
                    'learner:id,name',
                    'academicYear:id,name',
                    'semester:id,name',
                ]);

                if (! $user->hasRole('admin')) {
                    $query->whereExists(function ($subQuery) use ($user) {
                        $subQuery->selectRaw('1')
                            ->from('class_learners as cl_filter')
                            ->whereColumn('cl_filter.learner_id', 'attendances.learner_id')
                            ->whereColumn('cl_filter.academic_year_id', 'attendances.academic_year_id')
                            ->whereIn(
                                'cl_filter.class_id',
                                HomeroomTeacher::query()->select('class_id')->where('user_id', $user->id),
                            );
                    });
                }
            })
            ->columns([
                TextColumn::make('learner.name')
                    ->label('Peserta Didik')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('academicYear.name')
                    ->label('Tahun Ajaran')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('semester.name')
                    ->label('Semester')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('sick')
                    ->label('Sakit')
                    ->numeric()
                    ->sortable()
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('permission')
                    ->label('Izin')
                    ->numeric()
                    ->sortable()
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('absent')
                    ->label('Tanpa Keterangan')
                    ->numeric()
                    ->sortable()
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tabular-nums']),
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
                SelectFilter::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->options(fn (): array => ReferenceDataCache::academicYearOptions())
                    ->default(fn (): ?int => ReferenceDataCache::activeAcademicYear()['id'] ?? null)
                    ->placeholder('Semua Tahun Ajaran'),
                SelectFilter::make('semester_id')
                    ->label('Semester')
                    ->options(fn (): array => ReferenceDataCache::semesterOptions())
                    ->placeholder('Semua Semester'),
            ])
            ->recordActions([
                EditAction::make()->color('gray')->outlined()->iconButton()->icon('heroicon-o-pencil-square'),
                DeleteAction::make()->color('danger')->outlined()->iconButton()->icon('heroicon-o-trash'),
            ])
            ->emptyStateHeading('Belum ada absensi')
            ->emptyStateDescription('Belum ada presensi untuk pilihan saat ini. Gunakan tombol Buat Presensi atau Impor Presensi di atas untuk menambahkan data.')
            ->emptyStateIcon('heroicon-o-clipboard-document-list')
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->color('danger')->icon('heroicon-o-trash'),
                ]),
            ]);
    }

    /** @return array<int|string, string> */
    protected static function getClassOptions(): array
    {
        $user = Filament::auth()->user();

        if (! $user) {
            return [];
        }

        if ($user->hasRole('admin')) {
            return ReferenceDataCache::classOptions();
        }

        $classIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');

        if ($classIds->isEmpty()) {
            return [];
        }

        return ReferenceDataCache::classOptions(classIds: $classIds->all());
    }

    protected static function getDefaultClassId(): ?int
    {
        $user = Filament::auth()->user();

        if (! $user || $user->hasRole('admin')) {
            return null;
        }

        $classIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');

        return $classIds->count() === 1 ? (int) $classIds->first() : null;
    }

    /** @return array<int|string, string> */
    protected static function getLearnerOptions(mixed $classId, mixed $academicYearId): array
    {
        $user = Filament::auth()->user();

        if (! $user || blank($classId) || blank($academicYearId)) {
            return [];
        }

        if (! $user->hasRole('admin')) {
            $homeroomClassIds = HomeroomTeacher::where('user_id', $user->id)->pluck('class_id');

            if (! $homeroomClassIds->contains((int) $classId)) {
                return [];
            }
        }

        $learnerIds = ClassLearner::where('class_id', $classId)
            ->where('academic_year_id', $academicYearId)
            ->pluck('learner_id');

        return Learner::whereIn('id', $learnerIds)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAttendancePivot::route('/'),
            'manage' => ManageAttendances::route('/manage'),
        ];
    }
}
