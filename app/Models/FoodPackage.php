<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FoodPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'inclusions',
        'price_per_head',
        'min_guests',
        'is_active',
    ];

    protected $casts = [
        'price_per_head' => 'decimal:2',
        'min_guests' => 'integer',
        'is_active' => 'boolean',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
