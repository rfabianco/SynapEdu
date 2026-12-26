<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'allow_submissions_from',
        'due_date',
        'cutoff_date',
        'allow_online_text',
        'allow_file_upload',
        'max_files',
        'max_file_size_mb',
        'max_grade',
        'video_url',
    ];

    protected function casts(): array
    {
        return [
            'allow_submissions_from' => 'datetime',
            'due_date' => 'datetime',
            'cutoff_date' => 'datetime',
            'allow_online_text' => 'boolean',
            'allow_file_upload' => 'boolean',
            'max_grade' => 'decimal:2',
        ];
    }

    public function activity(): MorphOne
    {
        return $this->morphOne(CourseActivity::class, 'actable');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }
}

