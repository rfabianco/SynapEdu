<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'max_users',
        'monthly_price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'max_users'     => 'integer',
            'monthly_price' => 'decimal:2',
            'is_active'     => 'boolean',
        ];
    }

    public function institutions(): HasMany
    {
        return $this->hasMany(Institution::class, 'subscription_plan_id');
    }
}
