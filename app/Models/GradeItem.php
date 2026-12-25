<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradeItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'item_name',
        'item_type', // course, activity, manual
        'course_activity_id',
        'weight',
        'grademin',
        'grademax',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'grademin' => 'decimal:2',
            'grademax' => 'decimal:2',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(CourseActivity::class, 'course_activity_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(GradeGrade::class);
    }
}

