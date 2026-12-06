<?php

namespace App\Services;

use App\Models\AppNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;

class NotificationService
{
    public function notifyUser(
        int $userId,
        string $title,
        string $message,
        string $type = 'INFO',
        ?int $shipmentId = null
    ): ?AppNotification {
        if (! Schema::hasTable('notifications')) {
            return null;
        }

        return AppNotification::create([
            'user_id' => $userId,
            'shipment_id' => $shipmentId,
            'title' => $title,
            'message' => $message,
            'type' => strtoupper($type),
        ]);
    }

    public function unreadCountFor(int $userId): int
    {
        if (! Schema::hasTable('notifications')) {
            return 0;
        }

        return AppNotification::where('user_id', $userId)
            ->whereNull('read_at')
            ->count();
    }

    public function recentFor(int $userId, int $limit = 10): Collection
    {
        if (! Schema::hasTable('notifications')) {
            return new Collection();
        }

        return AppNotification::with('shipment')
            ->where('user_id', $userId)
            ->latest()
            ->take($limit)
            ->get();
    }

    public function markAsRead(AppNotification $notification): AppNotification
    {
        if (! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        return $notification->fresh();
    }

    public function markAllAsRead(int $userId): int
    {
        if (! Schema::hasTable('notifications')) {
            return 0;
        }

        return AppNotification::where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
