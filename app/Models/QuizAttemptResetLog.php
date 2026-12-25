<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttemptResetLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'institution_id',
        'quiz_id',
        'user_id',
        'reset_by',
        'reason_category',
        'justification',
        'previous_score',
        'previous_status',
    ];

    public const REASONS = [
        'falla_energia'        => '⚡ Corte o falla de energía eléctrica',
        'caida_internet'       => '🌐 Caída o desconexión de Internet',
        'fallo_dispositivo'    => '💻 Bloqueo o reinicio del computador / dispositivo',
        'autorizacion_docente' => '👨‍🏫 Reprogramación autorizada por el docente',
        'otro'                 => '📋 Otra contingencia técnica justificada',
    ];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function resetByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reset_by');
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason_category] ?? $this->reason_category;
    }
}

