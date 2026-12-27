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
        'institution_id',
        'attempt_number',
        'status', // in_progress, finished, abandoned
        'started_at',
        'finished_at',
        'total_score',
        'expelled_count',
        'reauthorize_count',
        'recognition_download_enabled',
        'snapshot_quiz_title',
        'snapshot_course_name',
        'snapshot_max_points',
        'snapshot_total_questions',
        'snapshot_correct_count',
        'snapshot_show_score',
        'last_expelled_reason',
        'last_expelled_at',
        'pending_expulsion_notice',
    ];

    protected function casts(): array
    {
        return [
            'started_at'                   => 'datetime',
            'finished_at'                  => 'datetime',
            'last_expelled_at'             => 'datetime',
            'total_score'                  => 'decimal:2',
            'snapshot_max_points'          => 'decimal:2',
            'snapshot_total_questions'     => 'integer',
            'snapshot_correct_count'       => 'integer',
            'snapshot_show_score'          => 'boolean',
            'expelled_count'               => 'integer',
            'reauthorize_count'            => 'integer',
            'recognition_download_enabled' => 'boolean',
            'pending_expulsion_notice'     => 'boolean',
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

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(QuizAttemptAnswer::class, 'attempt_id');
    }

    public function buildHistoricalSnapshotData(): array
    {
        $quiz = $this->quiz;
        $course = $quiz?->activity?->section?->course;
        $gradableQs = $quiz ? $quiz->questions->where('type', '!=', 'description') : collect();
        $maxPoints = $gradableQs->sum(fn($q) => (float) ($q->pivot->max_mark ?? $q->default_mark ?? 0));
        if ($maxPoints <= 0) {
            $maxPoints = (float) ($quiz?->max_grade ?? $this->snapshot_max_points ?? 0);
        }

        return [
            'institution_id'           => $course?->institution_id ?? $this->user?->institution_id ?? $this->institution_id,
            'snapshot_quiz_title'      => $quiz?->activity?->title ?: $this->snapshot_quiz_title,
            'snapshot_course_name'     => $course?->fullname ?: $this->snapshot_course_name,
            'snapshot_max_points'      => $maxPoints > 0 ? $maxPoints : $this->snapshot_max_points,
            'snapshot_total_questions' => $gradableQs->count() > 0 ? $gradableQs->count() : $this->snapshot_total_questions,
            'snapshot_correct_count'   => $this->answers->isNotEmpty()
                ? $this->answers->where('is_correct', true)->count()
                : $this->snapshot_correct_count,
            'snapshot_show_score'      => $quiz !== null ? (bool) $quiz->show_score_to_student : ($this->snapshot_show_score ?? true),
        ];
    }

    public function resolvedQuizTitle(): string
    {
        return $this->quiz?->activity?->title ?: ($this->snapshot_quiz_title ?: __('Examen'));
    }

    public function resolvedCourseName(): string
    {
        return $this->quiz?->activity?->section?->course?->fullname ?: ($this->snapshot_course_name ?: __('Curso archivado'));
    }

    public function resolvedTotalQuestions(): int
    {
        if ($this->quiz && $this->quiz->questions->isNotEmpty()) {
            return $this->quiz->questions->where('type', '!=', 'description')->count();
        }
        return (int) ($this->snapshot_total_questions ?? 0);
    }

    public function resolvedCorrectCount(): int
    {
        if ($this->answers->isNotEmpty()) {
            return $this->answers->where('is_correct', true)->count();
        }
        return (int) ($this->snapshot_correct_count ?? 0);
    }

    public function resolvedShowScore(bool $isStaff = false): bool
    {
        if ($isStaff) {
            return true;
        }
        if ($this->quiz !== null) {
            return (bool) $this->quiz->show_score_to_student;
        }
        return (bool) ($this->snapshot_show_score ?? true);
    }

    public function maxPossiblePoints(): float
    {
        $quiz = $this->quiz;
        if ($quiz) {
            $sum = (float) $quiz->questions
                ->where('type', '!=', 'description')
                ->sum(fn($q) => (float) ($q->pivot->max_mark ?? $q->default_mark ?? 0));

            if ($sum > 0) {
                return $sum;
            }
            if ((float) ($quiz->max_grade ?? 0) > 0) {
                return (float) $quiz->max_grade;
            }
        }

        return (float) ($this->snapshot_max_points ?? 0);
    }

    public function scorePercentage(): float
    {
        $max = $this->maxPossiblePoints();
        if ($max <= 0) {
            return 0.0;
        }

        return min(100.0, round(((float) $this->total_score / $max) * 100, 1));
    }

    public function isExcellentPerformance(float $threshold = 90.0): bool
    {
        if ($this->status !== 'finished') {
            return false;
        }

        return $this->scorePercentage() >= $threshold;
    }
}

