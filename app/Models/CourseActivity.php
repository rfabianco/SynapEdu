<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\HtmlMediaOptimizer;

class CourseActivity extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (CourseActivity $activity) {
            if (!empty($activity->description)) {
                $activity->description = HtmlMediaOptimizer::clean($activity->description);
            }
        });
    }

    protected $fillable = [
        'course_section_id',
        'title',
        'description',
        'type', // assignment, quiz, resource, page, forum
        'actable_type',
        'actable_id',
        'order',
        'due_date',
        'max_score',
        'is_visible',
        'require_completion',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'datetime',
            'is_visible' => 'boolean',
            'require_completion' => 'boolean',
            'max_score' => 'decimal:2',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class, 'course_section_id');
    }

    public function actable(): MorphTo
    {
        return $this->morphTo();
    }

    public function completions(): HasMany
    {
        return $this->hasMany(ActivityCompletion::class);
    }
}

