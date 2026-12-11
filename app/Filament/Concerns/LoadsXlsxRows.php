<?php

namespace App\Filament\Concerns;

use Filament\Notifications\Notification;
use PhpOffice\PhpSpreadsheet\IOFactory;

trait LoadsXlsxRows
{
    /**
     * @return array<int, array<int, mixed>>|null
     */
    protected function loadXlsxRows(string $path): ?array
    {
        try {
            $spreadsheet = IOFactory::load($path);

            return $spreadsheet->getActiveSheet()->toArray();
        } catch (\Throwable $e) {
            report($e);
            $this->addError('data.file', 'File Excel tidak dapat dibaca atau rusak.');

            Notification::make()
                ->danger()
                ->title('Gagal membaca file Excel')
                ->body('Pastikan file berformat .xlsx yang valid dan tidak terproteksi kata sandi.')
                ->send();

            return null;
        }
    }

    protected function notifyImportSessionExpired(): void
    {
        Notification::make()
            ->warning()
            ->title('Sesi import berakhir')
            ->body('Silakan unggah ulang dan pratinjau file Excel sebelum mengimpor.')
            ->send();

        $this->step = 1;
    }
}
