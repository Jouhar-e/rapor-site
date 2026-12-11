<?php

namespace App\Filament\Resources\Classes;

use App\Filament\Resources\Classes\Pages\ManageClasses;
use App\Filament\Resources\Classes\Pages\ManageClassHomeroomTeachers;
use App\Filament\Resources\Classes\Pages\ManageClassLearners;
use App\Filament\Resources\Classes\Pages\ManageClassSubjects;
use App\Models\Classes;
use App\Models\Phase;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ClassesResource extends Resource
{
    protected static ?string $model = Classes::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-library';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return 'Kelas';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Kelas';
    }

    /** @return array<int, Action> */
    public static function rombelActions(): array
    {
        return [
            Action::make('homeroomTeachers')->outlined()
                ->label('Wali Kelas')
                ->icon('heroicon-o-user-group')
                ->color('gray')
                ->url(fn (Model $record): string => static::getUrl('homeroom-teachers', ['record' => $record])),
            Action::make('learners')->outlined()
                ->label('Peserta Didik')
                ->icon('heroicon-o-academic-cap')
                ->color('gray')
                ->url(fn (Model $record): string => static::getUrl('learners', ['record' => $record])),
            Action::make('subjects')->outlined()
                ->label('Mata Pelajaran')
                ->icon('heroicon-o-table-cells')
                ->color('gray')
                ->url(fn (Model $record): string => static::getUrl('subjects', ['record' => $record])),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1) // Memaksa grid dasar menjadi 1 kolom penuh
            ->components([
                Wizard::make([
                    Step::make('Program & Fase')
                        ->icon('heroicon-o-academic-cap')
                        ->columns(2)
                        ->schema([
                            Select::make('program_id')
                                ->label('Program')
                                ->relationship('program', 'name')
                                ->required(),
                            Select::make('phase_id')
                                ->label('Fase')
                                ->options(fn () => Phase::where('is_active', true)->pluck('name', 'id'))
                                ->placeholder('Pilih Fase'),
                        ]),
                    Step::make('Identitas Kelas')
                        ->icon('heroicon-o-building-library')
                        ->columns(2)
                        ->schema([
                            TextInput::make('name')
                                ->label('Nama Kelas')
                                ->required()
                                ->maxLength(255),
                            Select::make('status')
                                ->label('Status')
                                ->options([
                                    'aktif' => 'Aktif',
                                    'nonaktif' => 'Nonaktif',
                                    'lulus' => 'Lulus',
                                ])
                                ->required()
                                ->default('aktif'),
                            Textarea::make('description')
                                ->label('Keterangan')
                                ->default(null)
                                ->columnSpanFull(),
                            Toggle::make('is_archived')
                                ->label('Diarsipkan')
                                ->default(false),
                        ]),
                ])
                    ->nextAction(fn (Action $action): Action => $action->label('Lanjut'))
                    ->previousAction(fn (Action $action): Action => $action->label('Kembali'))
                    ->columnSpanFull(), // Memaksa Wizard memenuhi seluruh ruang yang tersedia
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('program.name')
                    ->label('Program')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phase.name')
                    ->label('Fase')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Kelas')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->sortable()
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'aktif' => 'success',
                        'nonaktif' => 'danger',
                        'lulus' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'aktif' => 'Aktif',
                        'nonaktif' => 'Nonaktif',
                        'lulus' => 'Lulus',
                        default => $state,
                    })
                    ->searchable(),
                TextColumn::make('is_archived')
                    ->label('Diarsipkan')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Diarsipkan' : 'Aktif')
                    ->color(fn (bool $state): string => $state ? 'gray' : 'success'),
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
                TernaryFilter::make('is_archived')
                    ->label('Status Arsip')
                    ->placeholder('Semua kelas')
                    ->trueLabel('Diarsipkan')
                    ->falseLabel('Belum diarsipkan'),
            ])
            ->recordActions([
                ActionGroup::make(static::rombelActions())
                    ->label('Kelola Rombel')
                    ->icon('heroicon-o-table-cells')
                    ->color('info')
                    ->button()
                    ->outlined(),
                Action::make('archive')
                    ->label('Arsipkan')
                    ->icon('heroicon-o-archive-box')
                    ->color('gray')
                    ->outlined()
                    ->requiresConfirmation()
                    ->visible(fn (Classes $record): bool => ! $record->is_archived)
                    ->action(fn (Classes $record) => $record->update(['is_archived' => true])),
                Action::make('restore')
                    ->label('Aktifkan Kembali')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('success')
                    ->outlined()
                    ->requiresConfirmation()
                    ->visible(fn (Classes $record): bool => $record->is_archived)
                    ->action(fn (Classes $record) => $record->update(['is_archived' => false])),
                EditAction::make()->color('gray')->outlined()->iconButton()->icon('heroicon-o-pencil-square'),
                DeleteAction::make()->color('danger')->outlined()->iconButton()->icon('heroicon-o-trash')
                    ->before(function (DeleteAction $action, Classes $record) {
                        if ($record->classLearners()->count() > 0) {
                            Notification::make()
                                ->warning()
                                ->title('Tidak dapat menghapus')
                                ->body('Kelas ini masih memiliki peserta didik terkait.')
                                ->persistent()
                                ->send();
                            $action->halt();
                        } elseif ($record->subjects()->count() > 0) {
                            Notification::make()
                                ->warning()
                                ->title('Tidak dapat menghapus')
                                ->body('Kelas ini masih memiliki mata pelajaran terkait.')
                                ->persistent()
                                ->send();
                            $action->halt();
                        } elseif ($record->homeroomTeachers()->count() > 0) {
                            Notification::make()
                                ->warning()
                                ->title('Tidak dapat menghapus')
                                ->body('Kelas ini masih memiliki wali kelas terkait.')
                                ->persistent()
                                ->send();
                            $action->halt();
                        } elseif ($record->sourcePromotionMappings()->count() > 0 || $record->destinationPromotionMappings()->count() > 0) {
                            Notification::make()
                                ->warning()
                                ->title('Tidak dapat menghapus')
                                ->body('Kelas ini masih memiliki pemetaan kenaikan kelas terkait.')
                                ->persistent()
                                ->send();
                            $action->halt();
                        }
                    }),
            ])
            ->emptyStateHeading('Belum ada kelas')
            ->emptyStateDescription('Belum ada kelas yang terdaftar. Silakan buat kelas baru.')
            ->emptyStateIcon('heroicon-o-building-library')
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->color('danger')->icon('heroicon-o-trash')
                        ->before(function (DeleteBulkAction $action, $records) {
                            foreach ($records as $record) {
                                if ($record->classLearners()->count() > 0 || $record->subjects()->count() > 0 || $record->homeroomTeachers()->count() > 0 || $record->sourcePromotionMappings()->count() > 0 || $record->destinationPromotionMappings()->count() > 0) {
                                    Notification::make()
                                        ->warning()
                                        ->title('Tidak dapat menghapus')
                                        ->body('Beberapa kelas masih memiliki data terkait.')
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
            'index' => ManageClasses::route('/'),
            'homeroom-teachers' => ManageClassHomeroomTeachers::route('/{record}/homeroom-teachers'),
            'learners' => ManageClassLearners::route('/{record}/learners'),
            'subjects' => ManageClassSubjects::route('/{record}/subjects'),
        ];
    }
}
