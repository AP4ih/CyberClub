<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $fillable = [
        'user_id', 'computer_id', 'tariff_id', 'hourly_rate', 'starts_at', 'ends_at',
        'actual_ends_at', 'duration_hours', 'duration_minutes', 'total_price', 'status', 'comment',
        'promo_code', 'discount_amount', 'day_discount_amount', 'bonus_minutes', 'reminder_sent_at',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'actual_ends_at' => 'datetime',
        'duration_minutes' => 'integer',
        'hourly_rate' => 'decimal:2',
        'total_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'day_discount_amount' => 'decimal:2',
        'bonus_minutes' => 'integer',
        'reminder_sent_at' => 'datetime',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function computer(): BelongsTo { return $this->belongsTo(Computer::class); }
    public function tariff(): BelongsTo { return $this->belongsTo(Tariff::class); }
}
