<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Institution extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'type',
        'nit_tax_id',
        'contact_name',
        'email',
        'phone',
        'address',
        'logo_path',
        'show_logo_in_banner',
        'default_locale',
        'banner_title',
        'banner_subtitle',
        'banner_media_type',
        'banner_media_path',
        'banner_layout',
        'banner_size',
        'banner_media_width',
        'banner_media_height',
        'banner_media_fit',
        'banner_style',
        'banner_bg_color',
        'banner_accent_color',
        'banner_text_color',
        'banner_items',
        'monthly_fee',
        'subscription_plan_id',
        'max_users',
        'subscription_start',
        'subscription_end',
        'is_active',
        'status_notes',
    ];

    protected function casts(): array
    {
        return [
            'monthly_fee'         => 'decimal:2',
            'max_users'           => 'integer',
            'subscription_start'  => 'date',
            'subscription_end'   => 'date',
            'is_active'           => 'boolean',
            'show_logo_in_banner' => 'boolean',
            'banner_items'        => 'array',
        ];
    }

    public const TYPES = [
        'escuela'     => '🏫 Escuela / Primaria',
        'colegio'     => '🎓 Colegio / Bachillerato',
        'universidad' => '🏛️ Universidad / Educación Superior',
        'instituto'   => '📘 Instituto Técnico / Tecnológico',
        'academia'    => '💡 Academia / Centro de Capacitación',
        'otro'        => '🏢 Otra Institución',
    ];

    public function plan(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function activeUsersCount(): int
    {
        return $this->users()->count();
    }

    public function remainingUserSlots(): int
    {
        $limit = (int) ($this->max_users ?? 0);
        if ($limit <= 0) {
            return PHP_INT_MAX;
        }
        return max(0, $limit - $this->activeUsersCount());
    }

    public function canAddUsers(int $count = 1): bool
    {
        $limit = (int) ($this->max_users ?? 0);
        if ($limit <= 0) {
            return true;
        }
        return ($this->activeUsersCount() + $count) <= $limit;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(CourseCategory::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InstitutionPayment::class)->latest('payment_date');
    }

    /**
     * Verifica si la institución tiene el servicio activo y al día en pagos.
     */
    public function hasActiveService(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->subscription_end && now()->startOfDay()->gt($this->subscription_end)) {
            return false;
        }

        return true;
    }

    /**
     * Días restantes antes del corte (negativo si ya venció).
     */
    public function daysRemaining(): ?int
    {
        if (!$this->subscription_end) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->subscription_end->startOfDay(), false);
    }

    /**
     * Estado descriptivo del servicio para el panel del dueño del software.
     */
    public function serviceStatus(): string
    {
        if (!$this->is_active) {
            return 'suspended'; // Cortado manualmente
        }

        if ($this->subscription_end && now()->startOfDay()->gt($this->subscription_end)) {
            return 'expired'; // Cortado automáticamente por fecha fin vencida
        }

        $days = $this->daysRemaining();
        if ($days !== null && $days <= 5) {
            return 'expiring_soon'; // Próximo a vencer
        }

        return 'active';
    }
}

