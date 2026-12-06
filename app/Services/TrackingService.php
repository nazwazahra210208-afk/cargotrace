<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        private ShipmentService $shipmentService,
        private EtaService $etaService,
        private AuditLogService $auditLogService,
        private NotificationService $notificationService,
    ) {
    }

    /**
     * Record a historical tracking event with chronological order validation.
     *
     * @param  array<string, mixed>  $data
     */
    public function addEvent(Shipment $shipment, array $data, int $actorId): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actorId): TrackingEvent {
            $occurredAt = ! empty($data['occurred_at'])
                ? Carbon::parse($data['occurred_at'])
                : now();

            $latestEvent = $shipment->trackingEvents()
                ->reorder()
                ->orderByRaw('COALESCE(occurred_at, created_at) DESC')
                ->orderBy('id', 'DESC')
                ->first();

            if ($latestEvent) {
                $latestTime = $latestEvent->occurred_at ?? $latestEvent->created_at;
                if ($latestTime && $occurredAt->lt(Carbon::parse($latestTime))) {
                    throw ValidationException::withMessages([
                        'occurred_at' => 'Waktu tracking event ('.$occurredAt->format('Y-m-d H:i').') tidak boleh lebih awal dari event terakhir ('.Carbon::parse($latestTime)->format('Y-m-d H:i').').',
                    ]);
                }
            }

            $eventStatus = (string) ($data['status'] ?? $data['title'] ?? $shipment->status);
            $lifecycleStatuses = config('cargotrace.statuses', ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED']);
            $normalizedEventStatus = $this->shipmentService->normalizeStatus($eventStatus);

            // If the tracking event specifies an official lifecycle status, enforce state-machine validity
            if (in_array($normalizedEventStatus, $lifecycleStatuses, true)) {
                $currentNormalized = $this->shipmentService->normalizeStatus($shipment->status);
                if ($normalizedEventStatus !== $currentNormalized) {
                    $this->shipmentService->assertValidTransition($currentNormalized, $normalizedEventStatus);

                    $shipmentUpdates = ['status' => $normalizedEventStatus];
                    if ($normalizedEventStatus === 'DELIVERED' && empty($shipment->actual_arrival_at)) {
                        $shipmentUpdates['actual_arrival_at'] = $occurredAt;
                    }
                    $shipment->update($shipmentUpdates);
                }
                $eventStatusToStore = $normalizedEventStatus;
            } else {
                $eventStatusToStore = $eventStatus;
            }

            if (! empty($data['estimated_arrival_at'])) {
                $shipment->update([
                    'estimated_arrival_at' => Carbon::parse($data['estimated_arrival_at']),
                ]);
            }

            $locationDesc = trim((string) ($data['location_description'] ?? $data['location_name'] ?? ''));
            if ($locationDesc === '') {
                $locationDesc = $shipment->originLocation?->name ?? 'In Transit';
            }

            $description = trim((string) ($data['description'] ?? ''));
            if ($description === '') {
                $description = "Tracking update: {$eventStatusToStore}";
            }

            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => $eventStatusToStore,
                'location_description' => $locationDesc,
                'latitude' => isset($data['latitude']) && $data['latitude'] !== '' ? (float) $data['latitude'] : null,
                'longitude' => isset($data['longitude']) && $data['longitude'] !== '' ? (float) $data['longitude'] : null,
                'description' => $description,
                'occurred_at' => $occurredAt,
                'is_exception' => (bool) ($data['is_exception'] ?? false),
                'created_by' => $actorId,
            ]);

            $this->etaService->sync($shipment->fresh());

            $this->auditLogService->record(
                $actorId,
                'CREATE',
                'TrackingEvent',
                "Menambah tracking event \"{$eventStatusToStore}\" pada {$shipment->shipment_number}."
            );

            $this->notificationService->notifyUser(
                $shipment->user_id,
                "Update Tracking {$shipment->shipment_number}",
                "{$eventStatusToStore} di {$locationDesc}: {$description}",
                'TRACKING_UPDATE',
                $shipment->id
            );

            return $event->fresh('creator');
        });
    }
}
