<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingGroup extends Model
{
    protected $fillable = [
        'booking_code', 'user_id', 'starts_at', 'ends_at', 'actual_ends_at',
        'duration_minutes', 'total_price', 'status', 'comment',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'actual_ends_at' => 'datetime',
        'total_price' => 'decimal:2',
        'duration_minutes' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function isActiveSession(): bool
    {
        return in_array($this->status, ['confirmed', 'in_progress'], true)
            && $this->starts_at->lte(now())
            && $this->ends_at->gt(now());
    }
}
