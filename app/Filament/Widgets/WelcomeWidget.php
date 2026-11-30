<?php

namespace App\Filament\Widgets;

use App\Models\AcademicYear;
use App\Models\SchoolProfile;
use App\Models\Semester;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Storage;

class WelcomeWidget extends Widget
{
    protected string $view = 'filament.widgets.welcome';

    public function getColumnSpan(): int|string|array
    {
        return ['default' => 'full'];
    }

    public static function canView(): bool
    {
        return true;
    }

    protected function getViewData(): array
    {
        $timezone = 'Asia/Jakarta';
        $now = now($timezone)->locale('id');

        $activeYear = AcademicYear::where('is_active', true)->first();
        $activeSemester = $activeYear
            ? Semester::where('academic_year_id', $activeYear->id)->where('is_active', true)->first()
            : null;

        $user = Filament::auth()->user();

        $homeroomClasses = [];
        if ($user?->hasRole('tutor')) {
            $homeroomClasses = $user->homeroomTeachers()
                ->with('classes:id,name')
                ->get()
                ->pluck('classes.name')
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        $schoolProfile = SchoolProfile::first();
        $logoBase64 = null;

        if (filled($schoolProfile?->logo)) {
            foreach (['public', 'local'] as $disk) {
                if (! config("filesystems.disks.{$disk}")) {
                    continue;
                }

                try {
                    if (! Storage::disk($disk)->exists($schoolProfile->logo)) {
                        continue;
                    }

                    $mime = Storage::disk($disk)->mimeType($schoolProfile->logo) ?? 'image/png';
                    $logoBase64 = 'data:'.$mime.';base64,'.base64_encode(Storage::disk($disk)->get($schoolProfile->logo));
                } catch (\Throwable) {
                    continue;
                }

                break;
            }
        }

        return [
            'user' => $user,
            'homeroomClasses' => $homeroomClasses,
            'school' => $schoolProfile,
            'logoBase64' => $logoBase64,
            'greeting' => $this->getGreeting($now->hour),
            'date' => $now->translatedFormat('l, d F Y'),
            'time' => $now->format('H.i'),
            'timezone' => 'WIB',
            'timezoneIdentifier' => $timezone,
            'academicYear' => $activeYear?->name,
            'semester' => $activeSemester?->name,
            'canViewGrades' => $user?->can('grade.view') ?? false,
            'canPrintReport' => ($user?->can('report.view') || $user?->can('learner-report.view')) ?? false,
        ];
    }

    private function getGreeting(int $hour): string
    {
        return match (true) {
            $hour >= 4 && $hour <= 10 => 'Selamat Pagi',
            $hour >= 11 && $hour <= 14 => 'Selamat Siang',
            $hour >= 15 && $hour <= 17 => 'Selamat Sore',
            default => 'Selamat Malam',
        };
    }
}
