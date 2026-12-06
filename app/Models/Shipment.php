<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    protected $fillable = [
        'shipment_number',
        'user_id',
        'carrier_id',
        'origin_location_id',
        'destination_location_id',
        'cargo_type',
        'weight',
        'volume',
        'expected_departure_date',
        'expected_arrival_date',
        'estimated_arrival_at',
        'actual_arrival_at',
        'status',
        'is_delayed',
        'delay_hours',
        'delay_severity',
        'delay_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'volume' => 'decimal:2',
            'estimated_arrival_at' => 'datetime',
            'actual_arrival_at' => 'datetime',
            'is_delayed' => 'boolean',
            'delay_hours' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function originLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)
            ->orderByRaw('COALESCE(occurred_at, created_at) ASC')
            ->orderBy('id', 'ASC');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->latest('detected_at')->latest('id');
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }
}
