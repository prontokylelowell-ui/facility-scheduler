<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'facility_id',
        'start_time',
        'end_time',
        'purpose',
        'guest_count',
        'pwd_count',
        'children_count',
        'senior_count',
        'allergies',
        'facilitator_id',
        'food_package_id',
        'payment_method_id',
        'status',
        'admin_remarks',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'guest_count' => 'integer',
        'pwd_count' => 'integer',
        'children_count' => 'integer',
        'senior_count' => 'integer',
    ];

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public static function validStatuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_APPROVED,
            self::STATUS_REJECTED,
            self::STATUS_CANCELLED,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(BookingStatusLog::class);
    }

    public function facilitator(): BelongsTo
    {
        return $this->belongsTo(Facilitator::class);
    }

    public function foodPackage(): BelongsTo
    {
        return $this->belongsTo(FoodPackage::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(Activity::class, 'booking_activity');
    }

    public function foodOptions(): BelongsToMany
    {
        return $this->belongsToMany(FoodOption::class, 'booking_food_option');
    }

    public function approve($remarks = null): void
    {
        $this->status = self::STATUS_APPROVED;
        if ($remarks) {
            $this->admin_remarks = $remarks;
        }
        $this->save();
    }

    public function reject($remarks = null): void
    {
        $this->status = self::STATUS_REJECTED;
        if ($remarks) {
            $this->admin_remarks = $remarks;
        }
        $this->save();
    }

    public function cancel(): void
    {
        $this->status = self::STATUS_CANCELLED;
        $this->save();
    }
}
