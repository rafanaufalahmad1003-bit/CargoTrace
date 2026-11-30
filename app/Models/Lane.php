<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lane extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'origin_region',
        'destination_region',
        'delay_threshold_hours',
        'kpi',
        'focus_exception',
        'description',
        'is_active',
    ];

    protected $casts = [
        'delay_threshold_hours' => 'integer',
        'is_active' => 'boolean',
    ];

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function kpiLabel(): string
    {
        return \App\Support\Domain::KPI_LABELS[$this->kpi] ?? $this->kpi;
    }
}
