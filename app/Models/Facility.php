<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facility extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'facility_type_id',
        'location',
        'address',
        'map_url',
        'image',
        'capacity',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Public URL of the facility photo, or null when no photo file exists yet.
     * Views use this to fall back to a branded placeholder.
     */
    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return file_exists(public_path($this->image)) ? asset($this->image) : null;
    }

    public function facilityType(): BelongsTo
    {
        return $this->belongsTo(FacilityType::class);
    }

    public function operatingHours(): HasMany
    {
        return $this->hasMany(OperatingHour::class);
    }

    public function blackoutDates(): HasMany
    {
        return $this->hasMany(BlackoutDate::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** On-site meal options available at this facility. */
    public function foodOptions(): BelongsToMany
    {
        return $this->belongsToMany(FoodOption::class);
    }

    public function isAvailable($startTime, $endTime, $excludeBookingId = null): bool
    {
        return \DB::selectOne(
            'SELECT is_facility_available(?, ?::timestamptz, ?::timestamptz, ?) AS available',
            [$this->id, $startTime, $endTime, $excludeBookingId]
        )->available ?? false;
    }

    public function isBusy(): bool
    {
        return $this->bookings()
            ->where('status', 'approved')
            ->where('start_time', '<=', now())
            ->where('end_time', '>=', now())
            ->exists();
    }
}
