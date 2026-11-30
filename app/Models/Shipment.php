<?php

namespace App\Models;

use App\Services\EtaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shipment_number',
        'reference_number',
        'customer_id',
        'carrier_id',
        'lane_id',
        'origin_location_id',
        'destination_location_id',
        'cargo_type',
        'weight_kg',
        'volume_m3',
        'expected_departure',
        'expected_arrival',
        'estimated_arrival',
        'actual_departure',
        'delivered_at',
        'current_status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'expected_departure' => 'datetime',
        'expected_arrival' => 'datetime',
        'estimated_arrival' => 'datetime',
        'actual_departure' => 'datetime',
        'delivered_at' => 'datetime',
        'weight_kg' => 'float',
        'volume_m3' => 'float',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function lane(): BelongsTo
    {
        return $this->belongsTo(Lane::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->orderByDesc('detected_at');
    }

    public function latestEvent(): ?TrackingEvent
    {
        return $this->events()->get()->last();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isCustomer()) {
            return $query->where('customer_id', $user->id);
        }

        return $query;
    }

    public function scopeDelayed(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where(function (Builder $active) {
                $active->where('current_status', '!=', 'DELIVERED')
                    ->whereNotNull('estimated_arrival')
                    ->whereColumn('estimated_arrival', '>', 'expected_arrival');
            })->orWhere(function (Builder $delivered) {
                $delivered->where('current_status', 'DELIVERED')
                    ->whereNotNull('delivered_at')
                    ->whereColumn('delivered_at', '>', 'expected_arrival');
            });
        });
    }

    public function scopeOnTime(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where(function (Builder $active) {
                $active->where('current_status', '!=', 'DELIVERED')
                    ->where(function (Builder $inner) {
                        $inner->whereNull('estimated_arrival')
                            ->orWhereColumn('estimated_arrival', '<=', 'expected_arrival');
                    });
            })->orWhere(function (Builder $delivered) {
                $delivered->where('current_status', 'DELIVERED')
                    ->where(function (Builder $inner) {
                        $inner->whereNull('delivered_at')
                            ->orWhereColumn('delivered_at', '<=', 'expected_arrival');
                    });
            });
        });
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $query->when($filters['q'] ?? null, function (Builder $q, string $term) {
            $like = '%' . $term . '%';
            $q->where(function (Builder $inner) use ($like) {
                $inner->where('shipment_number', 'like', $like)
                    ->orWhere('reference_number', 'like', $like)
                    ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', $like))
                    ->orWhereHas('origin', fn (Builder $o) => $o->where('name', 'like', $like)->orWhere('code', 'like', $like))
                    ->orWhereHas('destination', fn (Builder $d) => $d->where('name', 'like', $like)->orWhere('code', 'like', $like));
            });
        });

        $query->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('current_status', $status));
        $query->when(($filters['view'] ?? null) === 'active', fn (Builder $q) => $q->where('current_status', '!=', 'DELIVERED'));
        $query->when(($filters['view'] ?? null) === 'delayed', fn (Builder $q) => $q->delayed());
        $query->when(($filters['view'] ?? null) === 'exceptions', fn (Builder $q) => $q->whereHas(
            'exceptions',
            fn (Builder $e) => $e->where('status', '!=', 'RESOLVED')
        ));
        $query->when($filters['carrier_id'] ?? null, fn (Builder $q, $id) => $q->where('carrier_id', $id));
        $query->when($filters['lane_id'] ?? null, fn (Builder $q, $id) => $q->where('lane_id', $id));
        $query->when($filters['origin_location_id'] ?? null, fn (Builder $q, $id) => $q->where('origin_location_id', $id));
        $query->when($filters['destination_location_id'] ?? null, fn (Builder $q, $id) => $q->where('destination_location_id', $id));
        $query->when(($filters['delay_status'] ?? null) === 'delayed', fn (Builder $q) => $q->delayed());
        $query->when(($filters['delay_status'] ?? null) === 'on_time', fn (Builder $q) => $q->onTime());
        $query->when($filters['date_from'] ?? null, fn (Builder $q, $date) => $q->whereDate('expected_departure', '>=', $date));
        $query->when($filters['date_to'] ?? null, fn (Builder $q, $date) => $q->whereDate('expected_departure', '<=', $date));

        $sort = $filters['sort'] ?? 'created_at';
        $dir = strtolower($filters['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $allowed = ['created_at', 'expected_departure', 'expected_arrival', 'shipment_number', 'current_status'];
        if (! in_array($sort, $allowed, true)) {
            $sort = 'created_at';
        }
        $query->orderBy($sort, $dir);

        if ($sort !== 'created_at') {
            $query->orderByDesc('id');
        }

        return $query;
    }

    public function eta(): array
    {
        return app(EtaService::class)->forShipment($this);
    }

    public function latestCoordinates(): ?array
    {
        $event = $this->events()->get()->reverse()->first(fn (TrackingEvent $e) => $e->latitude !== null && $e->longitude !== null);

        if ($event) {
            return ['latitude' => (float) $event->latitude, 'longitude' => (float) $event->longitude, 'at' => $event->occurred_at];
        }

        if ($this->origin) {
            return ['latitude' => (float) $this->origin->latitude, 'longitude' => (float) $this->origin->longitude, 'at' => null];
        }

        return null;
    }

    public function progressPercent(): int
    {
        $index = array_search($this->current_status, \App\Support\Domain::STATUSES, true);

        if ($index === false) {
            return 0;
        }

        return (int) round(($index / (count(\App\Support\Domain::STATUSES) - 1)) * 100);
    }

    public function isDelivered(): bool
    {
        return $this->current_status === 'DELIVERED';
    }
}
