<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        private EtaService $etaService,
        private AuditLogService $auditLogService,
        private NotificationService $notificationService,
    ) {
    }

    public function normalizeStatus(?string $status): string
    {
        $clean = strtoupper(trim(str_replace([' ', '-'], '_', (string) $status)));

        return match ($clean) {
            'CREATED' => 'CREATED',
            'BOOKED' => 'BOOKED',
            'PICKED_UP', 'PICKEDUP' => 'PICKED_UP',
            'IN_TRANSIT', 'INTRANSIT' => 'IN_TRANSIT',
            'DELIVERED' => 'DELIVERED',
            default => $clean,
        };
    }

    /**
     * @return list<string>
     */
    public function allowedNextStatuses(string $currentStatus): array
    {
        $normalized = $this->normalizeStatus($currentStatus);
        $transitions = config('cargotrace.transitions', []);

        return $transitions[$normalized] ?? [];
    }

    public function assertValidTransition(string $currentStatus, string $targetStatus): string
    {
        $current = $this->normalizeStatus($currentStatus);
        $target = $this->normalizeStatus($targetStatus);

        $validStatuses = config('cargotrace.statuses', ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED']);
        if (! in_array($target, $validStatuses, true)) {
            throw ValidationException::withMessages([
                'status' => "Status '{$targetStatus}' tidak dikenali. Gunakan: ".implode(', ', $validStatuses).'.',
            ]);
        }

        if ($current === $target) {
            return $target;
        }

        if ($current === 'DELIVERED') {
            throw ValidationException::withMessages([
                'status' => "Transisi ditolak: Pengiriman berstatus DELIVERED bersifat final (terminal) dan tidak dapat dikembalikan ke status {$target}.",
            ]);
        }

        $allowed = $this->allowedNextStatuses($current);
        if (! in_array($target, $allowed, true)) {
            $expected = empty($allowed) ? 'tidak ada (terminal)' : implode(', ', $allowed);
            throw ValidationException::withMessages([
                'status' => "Transisi tidak valid: Status {$current} hanya boleh berpindah ke [{$expected}], bukan {$target}.",
            ]);
        }

        return $target;
    }

    /**
     * Create a new shipment along with optional cargo items and initial tracking event.
     *
     * @param  array<string, mixed>  $data
     */
    public function createShipment(array $data, int $actorId): Shipment
    {
        return DB::transaction(function () use ($data, $actorId): Shipment {
            $origin = Location::find($data['origin_location_id']);

            $shipment = Shipment::create([
                'shipment_number' => strtoupper(trim((string) $data['shipment_number'])),
                'user_id' => (int) $data['user_id'],
                'carrier_id' => (int) $data['carrier_id'],
                'origin_location_id' => (int) $data['origin_location_id'],
                'destination_location_id' => (int) $data['destination_location_id'],
                'cargo_type' => $data['cargo_type'],
                'weight' => $data['weight'],
                'volume' => $data['volume'],
                'expected_departure_date' => $data['expected_departure_date'],
                'expected_arrival_date' => $data['expected_arrival_date'],
                'estimated_arrival_at' => $data['estimated_arrival_at'] ?? null,
                'status' => 'CREATED',
            ]);

            if (! empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    if (empty($item['item_name'])) {
                        continue;
                    }
                    ShipmentItem::create([
                        'shipment_id' => $shipment->id,
                        'item_name' => $item['item_name'],
                        'sku' => $item['sku'] ?? null,
                        'quantity' => (int) ($item['quantity'] ?? 1),
                        'weight' => $item['weight'] ?? null,
                        'volume' => $item['volume'] ?? null,
                        'description' => $item['description'] ?? null,
                    ]);
                }
            } else {
                ShipmentItem::create([
                    'shipment_id' => $shipment->id,
                    'item_name' => $data['cargo_type'],
                    'quantity' => 1,
                    'weight' => $data['weight'],
                    'volume' => $data['volume'],
                    'description' => 'Primary cargo manifest',
                ]);
            }

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => 'CREATED',
                'location_description' => $origin ? "{$origin->name} ({$origin->city})" : 'Origin Hub',
                'latitude' => $origin?->latitude,
                'longitude' => $origin?->longitude,
                'description' => 'Shipment order created in CargoTrace.',
                'occurred_at' => now(),
                'is_exception' => false,
                'created_by' => $actorId,
            ]);

            $this->etaService->sync($shipment);

            $this->auditLogService->record(
                $actorId,
                'CREATE',
                'Shipment',
                "Membuat shipment {$shipment->shipment_number} dengan status CREATED."
            );

            $this->notificationService->notifyUser(
                $shipment->user_id,
                "Shipment {$shipment->shipment_number} Dibuat",
                "Pengiriman Anda ({$shipment->cargo_type}) telah terdaftar dengan status CREATED.",
                'SHIPMENT_CREATED',
                $shipment->id
            );

            return $shipment->fresh(['carrier', 'originLocation', 'destinationLocation', 'items']);
        });
    }

    /**
     * Transition shipment status with strict lifecycle validation.
     */
    public function transitionStatus(Shipment $shipment, string $newStatus, int $actorId): Shipment
    {
        return DB::transaction(function () use ($shipment, $newStatus, $actorId): Shipment {
            $oldStatus = $this->normalizeStatus($shipment->status);
            $validatedStatus = $this->assertValidTransition($oldStatus, $newStatus);

            $updates = ['status' => $validatedStatus];
            if ($validatedStatus === 'DELIVERED' && empty($shipment->actual_arrival_at)) {
                $updates['actual_arrival_at'] = now();
            }

            $shipment->update($updates);
            $this->etaService->sync($shipment);

            if ($oldStatus !== $validatedStatus) {
                $this->auditLogService->record(
                    $actorId,
                    'UPDATE',
                    'Shipment',
                    "Status {$shipment->shipment_number} diubah dari {$oldStatus} menjadi {$validatedStatus}."
                );

                $this->notificationService->notifyUser(
                    $shipment->user_id,
                    "Status {$shipment->shipment_number}: {$validatedStatus}",
                    "Status pengiriman Anda diperbarui dari {$oldStatus} menjadi {$validatedStatus}.",
                    'STATUS_UPDATE',
                    $shipment->id
                );
            }

            return $shipment->fresh();
        });
    }

    /**
     * Update shipment attributes and optionally transition status.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateShipment(Shipment $shipment, array $data, int $actorId): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actorId): Shipment {
            $oldStatus = $this->normalizeStatus($shipment->status);

            if (array_key_exists('status', $data)) {
                $data['status'] = $this->assertValidTransition($oldStatus, (string) $data['status']);
                if ($data['status'] === 'DELIVERED' && empty($shipment->actual_arrival_at)) {
                    $data['actual_arrival_at'] = now();
                }
            }

            $shipment->update($data);
            $this->etaService->sync($shipment);

            $this->auditLogService->record(
                $actorId,
                'UPDATE',
                'Shipment',
                "Memperbarui data shipment {$shipment->shipment_number}."
            );

            $newStatus = $this->normalizeStatus($shipment->status);
            if ($oldStatus !== $newStatus) {
                $this->notificationService->notifyUser(
                    $shipment->user_id,
                    "Status {$shipment->shipment_number}: {$newStatus}",
                    "Status pengiriman Anda diperbarui menjadi {$newStatus}.",
                    'STATUS_UPDATE',
                    $shipment->id
                );
            }

            return $shipment->fresh(['carrier', 'originLocation', 'destinationLocation']);
        });
    }

    public function deleteShipment(Shipment $shipment, int $actorId): void
    {
        $number = $shipment->shipment_number;
        $shipment->delete();

        $this->auditLogService->record(
            $actorId,
            'DELETE',
            'Shipment',
            "Menghapus shipment {$number}."
        );
    }

    /**
     * Server-side search, filtering, sorting, and pagination for Shipments.
     *
     * @param  array<string, mixed>  $filters
     */
    public function filterAndPaginate(array $filters, ?User $viewer = null, int $perPage = 10): LengthAwarePaginator
    {
        $query = Shipment::with(['carrier', 'originLocation', 'destinationLocation', 'user'])
            ->withCount(['exceptions as open_exceptions_count' => function ($q) {
                $q->whereIn('status', ['OPEN', 'INVESTIGATING']);
            }]);

        if ($viewer && $viewer->role === 'customer') {
            $query->where('user_id', $viewer->id);
        }

        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $query->where(function ($q) use ($term) {
                $q->where('shipment_number', 'like', '%'.$term.'%')
                    ->orWhere('cargo_type', 'like', '%'.$term.'%');
            });
        }

        if (! empty($filters['shipment_number'])) {
            $term = trim((string) $filters['shipment_number']);
            $query->where('shipment_number', 'like', '%'.$term.'%');
        }

        if (! empty($filters['status'])) {
            $normalized = $this->normalizeStatus((string) $filters['status']);
            $legacy = match ($normalized) {
                'CREATED' => ['CREATED', 'Created'],
                'BOOKED' => ['BOOKED', 'Booked'],
                'PICKED_UP' => ['PICKED_UP', 'Picked Up'],
                'IN_TRANSIT' => ['IN_TRANSIT', 'In Transit'],
                'DELIVERED' => ['DELIVERED', 'Delivered'],
                default => [$normalized],
            };
            $query->whereIn('status', $legacy);
        }

        if (! empty($filters['carrier_id'])) {
            $query->where('carrier_id', (int) $filters['carrier_id']);
        }

        if (! empty($filters['origin_location_id'])) {
            $query->where('origin_location_id', (int) $filters['origin_location_id']);
        }

        if (! empty($filters['destination_location_id'])) {
            $query->where('destination_location_id', (int) $filters['destination_location_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('expected_departure_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('expected_arrival_date', '<=', $filters['date_to']);
        }

        if (isset($filters['delayed']) && $filters['delayed'] !== '' && $filters['delayed'] !== null) {
            $isDelayed = filter_var($filters['delayed'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isDelayed === true) {
                $query->where(function ($q) {
                    $q->where('is_delayed', true)
                        ->orWhere(function ($sub) {
                            $sub->whereNotIn('status', ['DELIVERED', 'Delivered'])
                                ->whereDate('expected_arrival_date', '<', now()->toDateString());
                        });
                });
            } elseif ($isDelayed === false) {
                $query->where('is_delayed', false);
            }
        }

        $allowedSorts = ['created_at', 'expected_arrival_date', 'expected_departure_date', 'shipment_number', 'status'];
        $sortBy = in_array($filters['sort_by'] ?? '', $allowedSorts, true) ? $filters['sort_by'] : 'created_at';
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortBy, $sortDir)->orderBy('id', 'desc')->paginate($perPage)->withQueryString();
    }
}
