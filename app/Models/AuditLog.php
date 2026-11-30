<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'action',
        'entity_type',
        'entity_id',
        'meta',
        'ip_address',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'shipment.created' => 'Shipment created',
            'shipment.updated' => 'Shipment updated',
            'shipment.deleted' => 'Shipment deleted',
            'shipment.status_changed' => 'Status changed',
            'tracking.added' => 'Tracking event added',
            'exception.created' => 'Exception raised',
            'exception.updated' => 'Exception updated',
            'exception.resolved' => 'Exception resolved',
            'carrier.created' => 'Carrier created',
            'carrier.updated' => 'Carrier updated',
            'location.created' => 'Location created',
            'location.updated' => 'Location updated',
            'lane.updated' => 'Lane configuration updated',
            'user.created' => 'User created',
            'user.updated' => 'User updated',
            'auth.login' => 'Signed in',
            default => ucfirst(str_replace(['.', '_'], ' ', (string) $this->action)),
        };
    }
}
