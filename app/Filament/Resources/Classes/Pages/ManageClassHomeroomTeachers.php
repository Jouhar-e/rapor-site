<?php

namespace App\Filament\Resources\Classes\Pages;

use App\Filament\Resources\Classes\ClassesResource;
use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\HomeroomTeacher;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class ManageClassHomeroomTeachers extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = ClassesResource::class;

    protected static ?string $title = 'Wali Kelas';

    protected string $view = 'filament.resources.classes.pages.manage-class-homeroom-teachers';

    public Classes $class;

    public function mount($record): void
    {
        $this->class = Classes::findOrFail($record);
    }

    public function getBreadcrumbs(): array
    {
        return [
            ClassesResource::getUrl('index') => 'Kelas',
            'Ubah Wali Kelas',
        ];
    }

    /** @return array<int, Select> */
    protected function teacherForm(): array
    {
        return [
            Select::make('user_id')
                ->label('Pengguna')
                ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id'))
                ->searchable()
                ->required(),
            Select::make('academic_year_id')
                ->label('Tahun Ajaran')
                ->options(fn () => AcademicYear::where('is_archived', false)->pluck('name', 'id'))
                ->default(fn () => AcademicYear::where('is_active', true)
                    ->where('is_archived', false)
                    ->value('id'))
                ->required(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(HomeroomTeacher::query()
                ->where('class_id', $this->class->id)
                ->with(['user', 'academicYear']))
            ->columns([
                TextColumn::make('user.name')
                    ->label('Wali Kelas')
                    ->searchable(),
                TextColumn::make('academicYear.name')
                    ->label('Tahun Ajaran')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('editHomeroomTeacher')->color('gray')->outlined()->iconButton()
                    ->label('Ubah')
                    ->icon('heroicon-o-pencil-square')
                    ->form($this->teacherForm())
                    ->fillForm(fn (HomeroomTeacher $record): array => $record->only(['user_id', 'academic_year_id']))
                    ->action(function (HomeroomTeacher $record, array $data): void {
                        $record->update($data);
                        $this->resetTable();

                        Notification::make()
                            ->title('Berhasil')
                            ->body('Wali kelas berhasil diperbarui.')
                            ->success()
                            ->send();
                    })
                    ->modalWidth('lg'),
                Action::make('removeHomeroomTeacher')->outlined()->iconButton()
                    ->label('Hapus')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (HomeroomTeacher $record): void {
                        $record->delete();
                        $this->resetTable();

                        Notification::make()
                            ->title('Berhasil')
                            ->body('Wali kelas berhasil dihapus.')
                            ->success()
                            ->send();
                    }),
            ])
            ->emptyStateHeading('Belum ada wali kelas')
            ->emptyStateDescription('Tambahkan wali kelas untuk tahun ajaran berjalan.')
            ->emptyStateIcon('heroicon-o-user-circle');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addHomeroomTeacher')->color('primary')
                ->label('Tambah Wali Kelas')
                ->icon('heroicon-m-plus')
                ->form($this->teacherForm())
                ->action(function (array $data): void {
                    HomeroomTeacher::create($data + ['class_id' => $this->class->id]);
                    $this->resetTable();

                    Notification::make()
                        ->title('Berhasil')
                        ->body('Wali kelas berhasil ditambahkan.')
                        ->success()
                        ->send();
                })
                ->modalWidth('lg'),
            Action::make('back')->outlined()
                ->label('Kembali')
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => ClassesResource::getUrl('index'))
                ->color('gray'),
        ];
    }
}
