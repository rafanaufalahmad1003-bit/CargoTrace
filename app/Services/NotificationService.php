<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Shipment;
use App\Models\User;

class NotificationService
{
    public function forShipmentCustomer(Shipment $shipment, string $type, string $title, string $message): AppNotification
    {
        return AppNotification::create([
            'user_id' => $shipment->customer_id,
            'shipment_id' => $shipment->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);
    }

    public function forStaff(string $type, string $title, string $message, ?int $shipmentId = null): void
    {
        User::query()
            ->whereIn('role', ['admin', 'operator'])
            ->where('is_active', true)
            ->get()
            ->each(function (User $user) use ($type, $title, $message, $shipmentId) {
                AppNotification::create([
                    'user_id' => $user->id,
                    'shipment_id' => $shipmentId,
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                ]);
            });
    }

    public function unreadCount(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        return AppNotification::where('user_id', $user->id)->whereNull('read_at')->count();
    }
}
