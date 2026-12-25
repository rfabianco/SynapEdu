<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstitutionPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'institution_id',
        'amount',
        'payment_date',
        'period_start',
        'period_end',
        'payment_method',
        'reference',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount'       => 'decimal:2',
            'payment_date' => 'date',
            'period_start' => 'date',
            'period_end'   => 'date',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }
}

