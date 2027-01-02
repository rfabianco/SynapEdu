<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quiz extends Model
{
    use HasFactory;

    protected $fillable = [
        'time_open',
        'time_close',
        'time_limit_minutes',
        'attempts_allowed',
        'passing_score',
        'shuffle_questions',
        'shuffle_answers',
        'max_grade',
        'is_paid',
        'price',
        'show_score_to_student',
        'show_review_to_student',
        'enable_anti_cheat',
        'parts_config',
    ];

    protected function casts(): array
    {
        return [
            'time_open' => 'datetime',
            'time_close' => 'datetime',
            'passing_score' => 'decimal:2',
            'max_grade' => 'decimal:2',
            'is_paid' => 'boolean',
            'price' => 'decimal:2',
            'show_score_to_student' => 'boolean',
            'show_review_to_student' => 'boolean',
            'enable_anti_cheat' => 'boolean',
            'shuffle_questions' => 'boolean',
            'shuffle_answers' => 'boolean',
            'parts_config' => 'array',
        ];
    }

    public function activity(): MorphOne
    {
        return $this->morphOne(CourseActivity::class, 'actable');
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'quiz_questions')
            ->withPivot(['order', 'max_mark', 'part_number', 'part_title'])
            ->withTimestamps()
            ->orderByPivot('part_number')
            ->orderByPivot('order');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(StudentQuizPayment::class);
    }

    public function resetLogs(): HasMany
    {
        return $this->hasMany(QuizAttemptResetLog::class)->latest();
    }

    /**
     * Verifica si el examen requiere pago y si el estudiante ya tiene un pago aprobado ('paid').
     */
    public function hasStudentPaid(int $userId): bool
    {
        if (!$this->is_paid || (float) $this->price <= 0) {
            return true;
        }

        return $this->payments()
            ->where('user_id', $userId)
            ->where('status', 'paid')
            ->exists();
    }
}
