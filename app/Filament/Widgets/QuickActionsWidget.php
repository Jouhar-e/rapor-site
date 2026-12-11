<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Learners\LearnerResource;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class QuickActionsWidget extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.quick-actions';

    public function getColumnSpan(): int|string|array
    {
        return [
            'default' => 'full',
            'md' => 2,
            'xl' => 8,
        ];
    }

    public static function canView(): bool
    {
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        return $user->hasRole('admin') || $user->hasRole('tutor');
    }

    protected function getViewData(): array
    {
        $user = Auth::user();
        $actions = $user?->hasRole('admin') ? $this->adminActions() : $this->tutorActions();

        return ['actions' => $actions];
    }

    /** @return array<int, array{label: string, description: string, icon: string, url: string, color: string}> */
    private function adminActions(): array
    {
        return [
            [
                'label' => 'Input Nilai',
                'description' => 'Kelola nilai akademik',
                'icon' => 'heroicon-o-pencil-square',
                'url' => route('filament.admin.resources.grades.index'),
                'color' => 'primary',
            ],
            [
                'label' => 'Input Absensi',
                'description' => 'Catat kehadiran warga belajar',
                'icon' => 'heroicon-o-calendar-days',
                'url' => route('filament.admin.resources.attendances.index'),
                'color' => 'success',
            ],
            [
                'label' => 'Cetak Rapor',
                'description' => 'Generate laporan rapor',
                'icon' => 'heroicon-o-printer',
                'url' => route('filament.admin.pages.cetak-rapot'),
                'color' => 'warning',
            ],
            [
                'label' => 'Kelola Warga Belajar',
                'description' => 'Buka daftar peserta didik',
                'icon' => 'heroicon-o-user-group',
                'url' => LearnerResource::getUrl('index'),
                'color' => 'info',
            ],
            [
                'label' => 'Kelola Tutor',
                'description' => 'Atur data pengajar',
                'icon' => 'heroicon-o-users',
                'url' => route('filament.admin.resources.tutors.index'),
                'color' => 'gray',
            ],
            [
                'label' => 'Backup Sistem',
                'description' => 'Cadangkan data sistem',
                'icon' => 'heroicon-o-circle-stack',
                'url' => route('filament.admin.resources.backup-histories.index'),
                'color' => 'danger',
            ],
        ];
    }

    /** @return array<int, array{label: string, description: string, icon: string, url: string, color: string}> */
    private function tutorActions(): array
    {
        return [
            [
                'label' => 'Input Nilai',
                'description' => 'Input nilai warga belajar',
                'icon' => 'heroicon-o-pencil-square',
                'url' => route('filament.admin.resources.grades.index'),
                'color' => 'primary',
            ],
            [
                'label' => 'Input Absensi',
                'description' => 'Catat kehadiran kelas',
                'icon' => 'heroicon-o-calendar-days',
                'url' => route('filament.admin.resources.attendances.manage'),
                'color' => 'success',
            ],
            [
                'label' => 'Catatan Wali Kelas',
                'description' => 'Kelola catatan wali kelas',
                'icon' => 'heroicon-o-document-text',
                'url' => route('filament.admin.resources.homeroom-notes.index'),
                'color' => 'info',
            ],
            [
                'label' => 'Cetak Rapor',
                'description' => 'Unduh rapor warga belajar',
                'icon' => 'heroicon-o-printer',
                'url' => route('filament.admin.pages.cetak-rapot'),
                'color' => 'warning',
            ],
        ];
    }
}
