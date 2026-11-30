<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentItem extends Model
{
    protected $fillable = [
        'shipment_id',
        'description',
        'quantity',
        'weight_kg',
        'volume_m3',
        'hs_code',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'weight_kg' => 'float',
        'volume_m3' => 'float',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }
}
