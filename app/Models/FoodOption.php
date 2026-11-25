<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class FoodOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'meal_type',
        'description',
        'price',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /** Facilities where this meal option is available on-site. */
    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class);
    }
}
