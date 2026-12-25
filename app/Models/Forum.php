<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class Forum extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'name',
        'description',
        'type', // general, news, q_and_a
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function activity(): MorphOne
    {
        return $this->morphOne(CourseActivity::class, 'actable');
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(ForumDiscussion::class)->orderByDesc('is_pinned')->orderByDesc('updated_at');
    }
}

