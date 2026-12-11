<?php

namespace App\Filament\Resources\HomeroomNotes\Pages;

use App\Filament\Resources\HomeroomNotes\HomeroomNoteResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageHomeroomNotes extends ManageRecords
{
    protected static string $resource = HomeroomNoteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->color('primary')->icon('heroicon-m-plus'),
            Action::make('import')->outlined()
                ->label('Impor Catatan')
                ->icon('heroicon-o-arrow-up-tray')
                ->url(fn (): string => route('filament.admin.pages.import-homeroom-note'))
                ->color('success'),
            Action::make('back')->outlined()
                ->label('Kembali')
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => HomeroomNoteResource::getUrl('index'))
                ->color('gray'),
        ];
    }
}
