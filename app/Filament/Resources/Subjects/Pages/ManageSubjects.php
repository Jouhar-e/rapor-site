<?php

namespace App\Filament\Resources\Subjects\Pages;

use App\Filament\Pages\ImportSubject;
use App\Filament\Resources\Subjects\SubjectResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSubjects extends ManageRecords
{
    protected static string $resource = SubjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->color('primary')->icon('heroicon-m-plus'),
            Action::make('import')
                ->label('Impor Mata Pelajaran')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->outlined()
                ->url(fn (): string => ImportSubject::getUrl()),
        ];
    }
}
