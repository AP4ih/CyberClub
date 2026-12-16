<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Computer extends Model
{
    protected $fillable = [
        'number', 'name', 'zone', 'tariff_id', 'cpu', 'gpu', 'ram', 'monitor',
        'status', 'description',
    ];

    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function isAvailableFor($start, $end): bool
    {
        if ($this->status !== 'active' || !$this->tariff || !$this->tariff->is_active) {
            return false;
        }

        return !$this->bookings()
            ->whereIn('status', ['confirmed', 'in_progress'])
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();
    }
}
