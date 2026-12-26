<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'quiz_id',
        'user_id',
        'attempt_number',
        'status', // in_progress, finished, abandoned
        'started_at',
        'finished_at',
        'total_score',
        'expelled_count',
        'reauthorize_count',
        'last_expelled_reason',
        'last_expelled_at',
        'pending_expulsion_notice',
    ];

    protected function casts(): array
    {
        return [
            'started_at'               => 'datetime',
            'finished_at'              => 'datetime',
            'last_expelled_at'         => 'datetime',
            'total_score'              => 'decimal:2',
            'expelled_count'           => 'integer',
            'reauthorize_count'        => 'integer',
            'pending_expulsion_notice' => 'boolean',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(QuizAttemptAnswer::class, 'attempt_id');
    }
}

