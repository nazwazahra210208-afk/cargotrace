<?php

namespace App\Services;

use App\Models\Shipment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class EtaService
{
    /**
     * Evaluate deterministic ETA & delay rules for a shipment.
     *
     * @return array{
     *     is_delayed: bool,
     *     delay_hours: int,
     *     severity: string,
     *     reason: string,
     *     reference_time: string|null,
     *     expected_arrival: string|null,
     *     exceeds_group_sla: bool,
     *     thresholds: array{low_max_hours: int, medium_max_hours: int, group_sla_hours: int}
     * }
     */
    public function evaluate(Shipment $shipment): array
    {
        $lowMax = (int) config('cargotrace.delay_thresholds.low_max_hours', 6);
        $mediumMax = (int) config('cargotrace.delay_thresholds.medium_max_hours', 24);
        $groupSla = (int) config('cargotrace.delay_thresholds.group_sla_hours', 12);

        $thresholds = [
            'low_max_hours' => $lowMax,
            'medium_max_hours' => $mediumMax,
            'group_sla_hours' => $groupSla,
        ];

        if (empty($shipment->expected_arrival_date)) {
            return [
                'is_delayed' => false,
                'delay_hours' => 0,
                'severity' => 'ON_TIME',
                'reason' => 'Tanggal estimasi tiba (ETA) belum ditetapkan.',
                'reference_time' => null,
                'expected_arrival' => null,
                'exceeds_group_sla' => false,
                'thresholds' => $thresholds,
            ];
        }

        $expectedArrival = Carbon::parse($shipment->expected_arrival_date)->endOfDay();
        $isDelivered = strcasecmp((string) $shipment->status, 'DELIVERED') === 0;

        if ($isDelivered) {
            $comparisonTime = $shipment->actual_arrival_at
                ? Carbon::parse($shipment->actual_arrival_at)
                : ($shipment->updated_at ? Carbon::parse($shipment->updated_at) : now());
            $contextLabel = 'waktu kedatangan aktual';
        } else {
            $estimatedAt = $shipment->estimated_arrival_at ? Carbon::parse($shipment->estimated_arrival_at) : null;
            $now = now();

            if ($estimatedAt && $estimatedAt->gt($now) && $estimatedAt->gt($expectedArrival)) {
                $comparisonTime = $estimatedAt;
                $contextLabel = 'estimasi kedatangan terbaru (revised ETA)';
            } else {
                $comparisonTime = $now;
                $contextLabel = 'waktu pengecekan saat ini';
            }
        }

        if ($comparisonTime->gt($expectedArrival)) {
            $delayHours = max(1, (int) ceil($expectedArrival->diffInMinutes($comparisonTime) / 60));

            $severity = match (true) {
                $delayHours <= $lowMax => 'LOW',
                $delayHours <= $mediumMax => 'MEDIUM',
                default => 'HIGH',
            };

            return [
                'is_delayed' => true,
                'delay_hours' => $delayHours,
                'severity' => $severity,
                'reason' => "Melewati batas expected arrival ({$expectedArrival->format('Y-m-d H:i')}) sebesar {$delayHours} jam berdasarkan {$contextLabel}.",
                'reference_time' => $comparisonTime->format('d M Y H:i'),
                'expected_arrival' => $expectedArrival->format('d M Y H:i'),
                'exceeds_group_sla' => $delayHours > $groupSla,
                'thresholds' => $thresholds,
            ];
        }

        return [
            'is_delayed' => false,
            'delay_hours' => 0,
            'severity' => 'ON_TIME',
            'reason' => $isDelivered
                ? 'Pengiriman tiba sesuai atau lebih cepat dari jadwal expected arrival.'
                : 'Pengiriman masih berada dalam rentang jadwal expected arrival yang ditentukan.',
            'reference_time' => $comparisonTime->format('d M Y H:i'),
            'expected_arrival' => $expectedArrival->format('d M Y H:i'),
            'exceeds_group_sla' => false,
            'thresholds' => $thresholds,
        ];
    }

    public function sync(Shipment $shipment): array
    {
        $evaluation = $this->evaluate($shipment);

        if (Schema::hasColumn('shipments', 'is_delayed')) {
            $shipment->forceFill([
                'is_delayed' => $evaluation['is_delayed'],
                'delay_hours' => $evaluation['delay_hours'],
                'delay_severity' => $evaluation['severity'],
                'delay_reason' => $evaluation['reason'],
            ])->saveQuietly();
        }

        return $evaluation;
    }
}
