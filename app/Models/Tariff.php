<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tariff extends Model
{
    protected $fillable = ['name', 'description', 'price_per_hour', 'is_active'];
    protected $casts = ['price_per_hour' => 'decimal:2', 'is_active' => 'boolean'];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function computers(): HasMany
    {
        return $this->hasMany(Computer::class);
    }
}
