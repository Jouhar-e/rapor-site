<?php

namespace App\Filament\Widgets;

use App\Models\SchoolProfile;
use App\Support\ReferenceDataCache;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Storage;

class WelcomeWidget extends Widget
{
    protected static bool $isLazy = false;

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

        $activeYear = ReferenceDataCache::activeAcademicYear();
        $activeSemester = $activeYear
            ? ReferenceDataCache::activeSemesterForYear((int) $activeYear['id'])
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
            'timestamp' => $now->timestamp * 1000,
            'academicYear' => $activeYear['name'] ?? null,
            'semester' => $activeSemester['name'] ?? null,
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
