<?php

namespace App\Providers;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\ClassLearner;
use App\Models\Extracurricular;
use App\Models\Grade;
use App\Models\GradePredicate;
use App\Models\GradingSetting;
use App\Models\HomeroomNote;
use App\Models\HomeroomTeacher;
use App\Models\Learner;
use App\Models\LearnerExtracurricular;
use App\Models\Notification;
use App\Models\Program;
use App\Models\PromotionMapping;
use App\Models\SchoolProfile;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Tutor;
use App\Models\User;
use App\Observers\AuditLogObserver;
use App\Support\ReferenceDataCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        try {
            if (Schema::hasTable('school_profiles')) {
                $school = ReferenceDataCache::schoolProfile();
                if ($school['name'] ?? null) {
                    config(['app.name' => $school['name']]);
                }
            }
        } catch (\Throwable) {
        }

        View::composer('filament.logo', function (ViewInstance $view): void {
            try {
                $school = ReferenceDataCache::schoolProfile();
                $logoBase64 = null;

                if (filled($school['logo'] ?? null)) {
                    foreach (['public', 'local'] as $disk) {
                        if (! config("filesystems.disks.{$disk}")) {
                            continue;
                        }

                        try {
                            if (! Storage::disk($disk)->exists($school['logo'])) {
                                continue;
                            }

                            $mime = Storage::disk($disk)->mimeType($school['logo']) ?? 'image/png';
                            $logoBase64 = 'data:'.$mime.';base64,'.base64_encode(Storage::disk($disk)->get($school['logo']));
                        } catch (\Throwable) {
                            continue;
                        }

                        break;
                    }
                }

                $view->with([
                    'school' => $school ? (object) $school : null,
                    'logoBase64' => $logoBase64,
                ]);
            } catch (\Throwable) {
                $view->with([
                    'school' => null,
                    'logoBase64' => null,
                ]);
            }
        });

        $models = [
            AcademicYear::class,
            Attendance::class,
            ClassLearner::class,
            Classes::class,
            Extracurricular::class,
            Grade::class,
            GradePredicate::class,
            GradingSetting::class,
            HomeroomNote::class,
            HomeroomTeacher::class,
            Learner::class,
            LearnerExtracurricular::class,
            Notification::class,
            Program::class,
            PromotionMapping::class,
            SchoolProfile::class,
            Semester::class,
            Subject::class,
            Tutor::class,
            User::class,
        ];

        foreach ($models as $model) {
            $model::observe(AuditLogObserver::class);
        }

        foreach ([
            AcademicYear::class,
            Classes::class,
            ClassLearner::class,
            HomeroomTeacher::class,
            SchoolProfile::class,
            Semester::class,
        ] as $model) {
            $model::saved(static function (Model $model): void {
                ReferenceDataCache::invalidate();
            });
            $model::deleted(static function (Model $model): void {
                ReferenceDataCache::invalidate();
            });
        }

        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
