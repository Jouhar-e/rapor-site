<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

class ImportPreviewTableWidget extends Widget
{
    protected string $view = 'filament.widgets.import-preview-table';

    /** @var array<int, array<string, mixed>> */
    public array $data = [];

    /** @var array<int, string> */
    public array $headers = [];

    public function mount(array $data = [], array $headers = []): void
    {
        $this->data = array_slice($data, 0, 10);
        $this->headers = array_values($headers);
    }
}
