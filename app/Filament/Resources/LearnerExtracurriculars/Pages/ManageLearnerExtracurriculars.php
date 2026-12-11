<?php

namespace App\Filament\Resources\LearnerExtracurriculars\Pages;

use App\Filament\Pages\ImportExtracurricular;
use App\Filament\Resources\LearnerExtracurriculars\LearnerExtracurricularResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageLearnerExtracurriculars extends ManageRecords
{
    protected static string $resource = LearnerExtracurricularResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->color('primary')->icon('heroicon-m-plus'),
            Action::make('import')->outlined()
                ->label('Impor Nilai Ekstrakurikuler')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->url(fn (): string => ImportExtracurricular::getUrl()),
            Action::make('back')->outlined()
                ->label('Kembali')
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => LearnerExtracurricularResource::getUrl('index'))
                ->color('gray'),
        ];
    }
}
