<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentException extends Model
{
    protected $fillable = [
        'shipment_id',
        'type',
        'severity',
        'status',
        'detected_at',
        'resolved_at',
        'description',
        'resolution_notes',
        'created_by',
        'resolved_by',
    ];

    protected $casts = [
        'detected_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isOpen(): bool
    {
        return $this->status !== 'RESOLVED';
    }

    public function resolutionHours(): ?float
    {
        if (! $this->resolved_at || ! $this->detected_at) {
            return null;
        }

        return round($this->detected_at->diffInMinutes($this->resolved_at) / 60, 1);
    }
}
