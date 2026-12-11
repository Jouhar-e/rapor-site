<?php

namespace App\Observers;

use App\Models\AuditLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogObserver
{
    protected static bool $loggingEnabled = true;

    /**
     * Matikan pencatatan model sementara saat aksi domain sudah dicatat
     * sekali oleh AuditService (misalnya import massal).
     */
    public static function withoutLogging(Closure $callback): mixed
    {
        $previous = static::$loggingEnabled;
        static::$loggingEnabled = false;

        try {
            return $callback();
        } finally {
            static::$loggingEnabled = $previous;
        }
    }

    public function created(Model $model): void
    {
        $this->log('create', $model);
    }

    public function updated(Model $model): void
    {
        $this->log('update', $model);
    }

    public function deleted(Model $model): void
    {
        $this->log('delete', $model);
    }

    protected function log(string $action, Model $model): void
    {
        if (! static::$loggingEnabled || ! Auth::check()) {
            return;
        }

        $hiddenAttributes = array_values(array_unique(array_merge(
            ['password', 'remember_token'],
            $model->getHidden(),
        )));

        $oldValues = match ($action) {
            'update' => Arr::except($model->getOriginal(), $hiddenAttributes),
            'delete' => Arr::except($model->getAttributes(), $hiddenAttributes),
            default => null,
        };

        $newValues = match ($action) {
            'create' => Arr::except($model->getAttributes(), $hiddenAttributes),
            'update' => Arr::except($model->getChanges(), $hiddenAttributes),
            default => null,
        };

        $status = $newValues['status'] ?? null;
        $action = match (true) {
            $action === 'update' && $status === 'published' => 'publish',
            $action === 'update' && $status === 'locked' => 'lock',
            default => $action,
        };

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model_type' => get_class($model),
            'model_id' => $model->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }
}
