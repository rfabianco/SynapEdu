<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'institution_id',
        'category_id',
        'fullname',
        'shortname',
        'slug',
        'summary',
        'cover_image',
        'cover_fit',
        'cover_height',
        'cover_width',
        'format',
        'start_date',
        'end_date',
        'enrollment_key',
        'is_published',
        'show_participants_to_students',
        'show_grades_to_students',
    ];

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'is_published' => 'boolean',
            'show_participants_to_students' => 'boolean',
            'show_grades_to_students' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class, 'category_id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(CourseSection::class)->orderBy('order');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_enrollments')
            ->wherePivot('role', 'student')
            ->withTimestamps();
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_enrollments')
            ->wherePivot('role', 'teacher')
            ->withTimestamps();
    }

    public function forums(): HasMany
    {
        return $this->hasMany(Forum::class);
    }

    public function gradeItems(): HasMany
    {
        return $this->hasMany(GradeItem::class);
    }

    /**
     * Resuelve el medio de portada del curso (imagen, GIF, video MP4/WebM o YouTube/Vimeo).
     */
    public function resolvedCoverMedia(): ?array
    {
        $url = trim((string) ($this->cover_image ?? ''));
        if ($url === '') {
            return null;
        }

        $video = \App\Support\HtmlMediaOptimizer::resolveVideoEmbed($url, false);
        if ($video) {
            if (($video['provider'] ?? null) === 'youtube' && !empty($video['video_id'])) {
                $video['thumb'] = 'https://img.youtube.com/vi/' . $video['video_id'] . '/hqdefault.jpg';
            }
            return $video;
        }

        return [
            'kind' => 'image',
            'src'  => $url,
        ];
    }
}

