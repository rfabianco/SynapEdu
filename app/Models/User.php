<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'institution_id',
        'name',
        'username',
        'document_id',
        'email',
        'avatar_path',
        'avatar_preset',
        'password',
        'plain_password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'plain_password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public static function avatarPresets(): array
    {
        return [
            'grad_blue'   => ['emoji' => '🎓', 'bg' => 'from-sky-500 to-indigo-600'],
            'student_f'   => ['emoji' => '👩‍🎓', 'bg' => 'from-pink-500 to-purple-600'],
            'student_m'   => ['emoji' => '👨‍🎓', 'bg' => 'from-blue-500 to-cyan-600'],
            'owl'         => ['emoji' => '🦉', 'bg' => 'from-amber-500 to-orange-600'],
            'fox'         => ['emoji' => '🦊', 'bg' => 'from-orange-500 to-rose-600'],
            'lion'        => ['emoji' => '🦁', 'bg' => 'from-yellow-500 to-amber-600'],
            'panda'       => ['emoji' => '🐼', 'bg' => 'from-slate-600 to-slate-800'],
            'rocket'      => ['emoji' => '🚀', 'bg' => 'from-indigo-600 to-violet-700'],
            'star'        => ['emoji' => '🌟', 'bg' => 'from-emerald-500 to-teal-600'],
            'art'         => ['emoji' => '🎨', 'bg' => 'from-fuchsia-500 to-pink-600'],
            'science'     => ['emoji' => '🔬', 'bg' => 'from-cyan-500 to-blue-600'],
            'code'        => ['emoji' => '💻', 'bg' => 'from-slate-700 to-indigo-800'],
        ];
    }

    public function hasTwoFactorEnabled(): bool
    {
        return !empty($this->two_factor_secret) && !is_null($this->two_factor_confirmed_at);
    }

    public function getDecryptedTwoFactorSecret(): ?string
    {
        if (empty($this->two_factor_secret)) {
            return null;
        }
        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($this->two_factor_secret);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function getDecryptedRecoveryCodes(): array
    {
        if (empty($this->two_factor_recovery_codes)) {
            return [];
        }
        try {
            $decoded = json_decode(\Illuminate\Support\Facades\Crypt::decryptString($this->two_factor_recovery_codes), true);
            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getDecryptedPlainPassword(): ?string
    {
        if (empty($this->plain_password)) {
            return null;
        }
        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($this->plain_password);
        } catch (\Throwable $e) {
            return $this->plain_password;
        }
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if (!empty($user->plain_password) && !str_starts_with($user->plain_password, 'eyJpdiI6')) {
                $user->plain_password = \Illuminate\Support\Facades\Crypt::encryptString($user->plain_password);
            }
        });
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * Determina si el usuario es exclusivamente el Super Administrador global de la plataforma.
     * Ningún administrador de institución (admin/manager), docente ni estudiante tiene este acceso.
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin') && is_null($this->institution_id);
    }

    public function isSoftwareOwner(): bool
    {
        return $this->isSuperAdmin();
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    public function enrolledCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_enrollments')
            ->withPivot(['role', 'status', 'enrolled_at'])
            ->withTimestamps();
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function assignmentSubmissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }
}
