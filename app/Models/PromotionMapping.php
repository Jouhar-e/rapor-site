<?php

namespace App\Models;

use App\Models\Concerns\HasAcademicYearScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['source_class_id', 'destination_class_id', 'academic_year_id', 'promoted_at', 'notes'])]
class PromotionMapping extends Model
{
    public const STATUS_PROMOTED = 'promoted';

    public const STATUS_GRADUATED_EXTERNAL = 'graduated_external';

    public const STATUS_GRADUATED_CONTINUE_PAKET_C = 'graduated_continue_paket_c';

    public const STATUS_GRADUATED = 'graduated';

    public const STATUS_RETAINED = 'retained';

    use HasAcademicYearScope;

    /** @return array<string, string> */
    public static function statusLabels(): array
    {
        return [
            self::STATUS_PROMOTED => 'Naik Kelas',
            self::STATUS_GRADUATED_EXTERNAL => 'Lulus - Pindah ke SMA/SMK',
            self::STATUS_GRADUATED_CONTINUE_PAKET_C => 'Lulus - Lanjut Paket C',
            self::STATUS_GRADUATED => 'Lulus',
            self::STATUS_RETAINED => 'Tinggal Kelas',
        ];
    }

    public static function statusLabel(string $status): string
    {
        return self::statusLabels()[$status] ?? $status;
    }

    protected function casts(): array
    {
        return [
            'promoted_at' => 'datetime',
        ];
    }

    public function sourceClass(): BelongsTo
    {
        return $this->belongsTo(Classes::class, 'source_class_id');
    }

    public function destinationClass(): BelongsTo
    {
        return $this->belongsTo(Classes::class, 'destination_class_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
