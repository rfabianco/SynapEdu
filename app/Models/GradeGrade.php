<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeGrade extends Model
{
    use HasFactory;

    protected $fillable = [
        'grade_item_id',
        'user_id',
        'final_grade',
        'feedback',
        'graded_by',
    ];

    protected function casts(): array
    {
        return [
            'final_grade' => 'decimal:2',
        ];
    }

    public function gradeItem(): BelongsTo
    {
        return $this->belongsTo(GradeItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}

