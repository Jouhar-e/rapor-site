<?php

namespace App\Filament\Pages;

use App\Models\PromotionMapping;
use App\Services\ExcelService;
use App\Support\ReferenceDataCache;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ReportPromotions extends Page implements HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path';

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Laporan Kenaikan Kelas';

    protected ?string $heading = 'Laporan Kenaikan Kelas';

    protected string $view = 'filament.pages.report-promotions';

    public function getBreadcrumbs(): array
    {
        return [
            route('filament.admin.pages.dashboard') => 'Beranda',
            'Laporan',
            'Laporan Kenaikan Kelas',
        ];
    }

    public static function canAccess(): bool
    {
        return auth()->user()->can('report.view');
    }

    public ?array $filters = [];

    public function mount(): void
    {
        $activeYear = ReferenceDataCache::activeAcademicYear();

        $this->form->fill([
            'academic_year_id' => $activeYear['id'] ?? null,
        ]);
    }

    public function updated($propertyName): void
    {
        if (str_starts_with($propertyName, 'filters.')) {
            $this->resetTable();
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('academic_year_id')
                    ->label('Tahun Ajaran')
                    ->options(fn (): array => ReferenceDataCache::academicYearOptions(activeOnly: false))
                    ->searchable()
                    ->preload()
                    ->placeholder('Semua')
                    ->reactive()
                    ->afterStateUpdated(fn () => $this->resetTable()),
            ])
            ->columns(['default' => 1, 'md' => 1])
            ->statePath('filters');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->promotionResultsQuery())
            ->columns([
                TextColumn::make('learner_name')->label('Peserta Didik')->searchable()->sortable(),
                TextColumn::make('nis')->label('NIS')->searchable()->sortable(),
                TextColumn::make('source_class_name')->label('Kelas Asal')->sortable(),
                TextColumn::make('destination_class_name')->label('Kelas Tujuan')->placeholder('-')->sortable(),
                TextColumn::make('source_year_name')->label('Tahun Ajaran Sumber')->sortable(),
                TextColumn::make('target_year_name')->label('Tahun Ajaran Tujuan')->placeholder('-')->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn (string $state): string => PromotionMapping::statusLabel($state))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        PromotionMapping::STATUS_GRADUATED,
                        PromotionMapping::STATUS_GRADUATED_EXTERNAL,
                        PromotionMapping::STATUS_GRADUATED_CONTINUE_PAKET_C => 'success',
                        PromotionMapping::STATUS_RETAINED => 'warning',
                        default => 'primary',
                    })
                    ->sortable(),
                TextColumn::make('promoted_at')->label('Tanggal Proses')->dateTime()->sortable(),
                TextColumn::make('notes')->label('Catatan')->limit(50),
            ])
            ->headerActions([
                Action::make('exportCsv')->color('success')->outlined()
                    ->label('Ekspor Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn () => $this->exportCsv()),
            ])
            ->emptyStateHeading('Belum ada riwayat kenaikan kelas')
            ->emptyStateDescription('Riwayat kenaikan kelas untuk tahun ajaran terpilih akan muncul di sini.')
            ->emptyStateIcon('heroicon-o-arrow-trending-up');
    }

    public function exportCsv(): StreamedResponse
    {
        $rows = $this->promotionResultsQuery()->get();

        return app(ExcelService::class)->exportReport('promotions.xlsx', [
            'Peserta Didik', 'NIS', 'Kelas Asal', 'Kelas Tujuan', 'Tahun Ajaran Sumber',
            'Tahun Ajaran Tujuan', 'Status', 'Tanggal Proses', 'Catatan',
        ], $rows, fn ($row) => [
            $row->learner_name,
            $row->nis,
            $row->source_class_name,
            $row->destination_class_name,
            $row->source_year_name,
            $row->target_year_name,
            PromotionMapping::statusLabel($row->status),
            $row->promoted_at,
            $row->notes,
        ]);
    }

    protected function promotionResultsQuery(): Builder
    {
        return PromotionMapping::query()
            ->withoutGlobalScopes()
            ->from('promotion_results as promotion_results')
            ->join('promotion_mappings', 'promotion_mappings.id', '=', 'promotion_results.promotion_mapping_id')
            ->join('learners', 'learners.id', '=', 'promotion_results.learner_id')
            ->join('classes as source_classes', 'source_classes.id', '=', 'promotion_mappings.source_class_id')
            ->leftJoin('classes as destination_classes', 'destination_classes.id', '=', 'promotion_mappings.destination_class_id')
            ->join('academic_years as source_years', 'source_years.id', '=', 'promotion_mappings.academic_year_id')
            ->leftJoin('academic_years as target_years', 'target_years.id', '=', 'promotion_results.target_academic_year_id')
            ->select([
                'promotion_results.id',
                'promotion_results.status',
                'learners.name as learner_name',
                'learners.nis',
                'source_classes.name as source_class_name',
                'destination_classes.name as destination_class_name',
                'source_years.name as source_year_name',
                'target_years.name as target_year_name',
                'promotion_mappings.promoted_at',
                'promotion_mappings.notes',
            ])
            ->when(
                $this->filters['academic_year_id'] ?? null,
                fn (Builder $query, $yearId) => $query->where('promotion_mappings.academic_year_id', $yearId),
            );
    }
}
