<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        private AuditLogService $auditLogService,
        private NotificationService $notificationService,
    ) {
    }

    /**
     * Report a new shipment exception and record an exception marker on the tracking timeline.
     *
     * @param  array<string, mixed>  $data
     */
    public function reportException(Shipment $shipment, array $data, int $actorId): ShipmentException
    {
        $allowedTypes = config('cargotrace.exception_types', []);
        $allowedSeverities = config('cargotrace.exception_severities', []);

        $type = strtoupper(trim((string) ($data['exception_type'] ?? '')));
        $severity = strtoupper(trim((string) ($data['severity'] ?? '')));

        if (! in_array($type, $allowedTypes, true)) {
            throw ValidationException::withMessages([
                'exception_type' => 'Jenis exception tidak valid. Gunakan: '.implode(', ', $allowedTypes).'.',
            ]);
        }

        if (! in_array($severity, $allowedSeverities, true)) {
            throw ValidationException::withMessages([
                'severity' => 'Severity tidak valid. Gunakan: '.implode(', ', $allowedSeverities).'.',
            ]);
        }

        return DB::transaction(function () use ($shipment, $type, $severity, $data, $actorId): ShipmentException {
            $now = now();

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'exception_type' => $type,
                'severity' => $severity,
                'status' => 'OPEN',
                'description' => $data['description'],
                'reported_by' => $actorId,
                'detected_at' => $now,
            ]);

            $latestLoc = $shipment->trackingEvents()->reorder()->latest('id')->first();

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => "EXCEPTION: {$type}",
                'location_description' => $latestLoc?->location_description ?? ($shipment->originLocation?->name ?? 'Operational Checkpoint'),
                'latitude' => $latestLoc?->latitude,
                'longitude' => $latestLoc?->longitude,
                'description' => "[{$severity}] {$data['description']}",
                'occurred_at' => $now,
                'is_exception' => true,
                'created_by' => $actorId,
            ]);

            $this->auditLogService->record(
                $actorId,
                'CREATE',
                'ShipmentException',
                "Kendala \"{$type}\" ({$severity}) dicatat pada {$shipment->shipment_number}."
            );

            $this->notificationService->notifyUser(
                $shipment->user_id,
                "Peringatan Kendala {$shipment->shipment_number}: {$type}",
                "Terdeteksi kendala ({$severity}): {$data['description']}",
                'EXCEPTION_ALERT',
                $shipment->id
            );

            return $exception;
        });
    }

    /**
     * Transition an exception status: OPEN -> INVESTIGATING -> RESOLVED.
     */
    public function updateStatus(
        ShipmentException $exception,
        string $newStatus,
        ?string $resolutionNotes,
        int $actorId
    ): ShipmentException {
        $target = strtoupper(trim($newStatus));
        $allowedStatuses = config('cargotrace.exception_statuses', ['OPEN', 'INVESTIGATING', 'RESOLVED']);

        if (! in_array($target, $allowedStatuses, true)) {
            throw ValidationException::withMessages([
                'status' => 'Status exception tidak valid. Gunakan: '.implode(', ', $allowedStatuses).'.',
            ]);
        }

        $current = strtoupper((string) $exception->status);
        if ($current === 'RESOLVED' && $target !== 'RESOLVED') {
            throw ValidationException::withMessages([
                'status' => 'Exception yang sudah RESOLVED tidak dapat dibuka kembali.',
            ]);
        }

        if ($current === 'INVESTIGATING' && $target === 'OPEN') {
            throw ValidationException::withMessages([
                'status' => 'Exception yang sedang INVESTIGATING tidak dapat dikembalikan ke OPEN.',
            ]);
        }

        $updates = [
            'status' => $target,
        ];

        if ($resolutionNotes !== null && trim($resolutionNotes) !== '') {
            $updates['resolution_notes'] = trim($resolutionNotes);
        }

        if ($target === 'RESOLVED' && empty($exception->resolved_at)) {
            $updates['resolved_at'] = now();
        }

        $exception->update($updates);
        $shipment = $exception->shipment;

        $this->auditLogService->record(
            $actorId,
            'UPDATE',
            'ShipmentException',
            "Status exception #{$exception->id} ({$exception->exception_type}) diubah menjadi {$target}."
        );

        if ($shipment) {
            $this->notificationService->notifyUser(
                $shipment->user_id,
                "Update Kendala {$shipment->shipment_number}: {$target}",
                "Kendala {$exception->exception_type} saat ini berstatus {$target}".($resolutionNotes ? " ({$resolutionNotes})" : '.'),
                'EXCEPTION_UPDATE',
                $shipment->id
            );
        }

        return $exception->fresh();
    }
}
