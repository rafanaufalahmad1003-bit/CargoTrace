<?php

namespace App\Support;

class Domain
{
    public const ROLES = ['admin', 'operator', 'customer'];

    public const STATUSES = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];

    /**
     * Allowed status transitions. DELIVERED is terminal: it must never move back
     * without a dedicated procedure (brief, slide 06).
     */
    public const TRANSITIONS = [
        'CREATED' => ['BOOKED'],
        'BOOKED' => ['PICKED_UP'],
        'PICKED_UP' => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED'],
        'DELIVERED' => [],
    ];

    public const STATUS_LABELS = [
        'CREATED' => 'Created',
        'BOOKED' => 'Booked',
        'PICKED_UP' => 'Picked Up',
        'IN_TRANSIT' => 'In Transit',
        'DELIVERED' => 'Delivered',
    ];

    public const EVENT_TYPES = ['PICKUP', 'DEPARTURE', 'ARRIVAL', 'CUSTOMS', 'CHECKPOINT', 'EXCEPTION', 'DELIVERY'];

    public const EVENT_TYPE_LABELS = [
        'PICKUP' => 'Pickup',
        'DEPARTURE' => 'Departure',
        'ARRIVAL' => 'Arrival',
        'CUSTOMS' => 'Customs',
        'CHECKPOINT' => 'Checkpoint',
        'EXCEPTION' => 'Exception',
        'DELIVERY' => 'Delivery',
    ];

    public const EXCEPTION_TYPES = [
        'CUSTOMS_HOLD',
        'WEATHER_DELAY',
        'PORT_CONGESTION',
        'DAMAGED',
        'MISROUTED',
        'DOCUMENTATION_ISSUE',
    ];

    public const EXCEPTION_TYPE_LABELS = [
        'CUSTOMS_HOLD' => 'Customs Hold',
        'WEATHER_DELAY' => 'Weather Delay',
        'PORT_CONGESTION' => 'Port Congestion',
        'DAMAGED' => 'Damaged',
        'MISROUTED' => 'Misrouted',
        'DOCUMENTATION_ISSUE' => 'Documentation Issue',
    ];

    public const SEVERITIES = ['LOW', 'MEDIUM', 'HIGH'];

    public const EXCEPTION_STATUSES = ['OPEN', 'INVESTIGATING', 'RESOLVED'];

    public const EXCEPTION_STATUS_LABELS = [
        'OPEN' => 'Open',
        'INVESTIGATING' => 'Investigating',
        'RESOLVED' => 'Resolved',
    ];

    public const CARRIER_MODES = ['OCEAN', 'AIR', 'ROAD', 'COURIER'];

    public const DELAY_SEVERITIES = ['NONE', 'LOW', 'MEDIUM', 'HIGH'];

    public const KPI_LABELS = [
        'on_time_rate' => 'On-time delivery rate',
        'avg_delay' => 'Average delay duration',
        'resolution_time' => 'Exception resolution time',
    ];

    public static function statusLabel(?string $status): string
    {
        return self::STATUS_LABELS[$status] ?? ucfirst(strtolower((string) $status));
    }

    public static function exceptionTypeLabel(?string $type): string
    {
        return self::EXCEPTION_TYPE_LABELS[$type] ?? ucfirst(strtolower(str_replace('_', ' ', (string) $type)));
    }

    public static function exceptionStatusLabel(?string $status): string
    {
        return self::EXCEPTION_STATUS_LABELS[$status] ?? ucfirst(strtolower((string) $status));
    }

    public static function eventTypeLabel(?string $type): string
    {
        return self::EVENT_TYPE_LABELS[$type] ?? ucfirst(strtolower((string) $type));
    }

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public static function nextStatuses(string $from): array
    {
        return self::TRANSITIONS[$from] ?? [];
    }

    public static function statusTone(string $status): string
    {
        return match ($status) {
            'CREATED' => 'slate',
            'BOOKED' => 'blue',
            'PICKED_UP' => 'indigo',
            'IN_TRANSIT' => 'teal',
            'DELIVERED' => 'green',
            default => 'slate',
        };
    }

    public static function severityTone(?string $severity): string
    {
        return match ($severity) {
            'LOW' => 'blue',
            'MEDIUM' => 'orange',
            'HIGH' => 'red',
            default => 'slate',
        };
    }

    public static function delayTone(?string $severity): string
    {
        return match ($severity) {
            'LOW' => 'orange',
            'MEDIUM' => 'orange',
            'HIGH' => 'red',
            default => 'green',
        };
    }
}
