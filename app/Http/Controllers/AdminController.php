<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(Request $request): View
    {
        $totalUsers = User::count();
        $totalOperators = User::where('role', 'operator')->count();
        $totalCustomers = User::where('role', 'customer')->count();
        $totalCarriers = Carrier::count();
        $totalLocations = Location::count();

        $totalShipments = Shipment::count();
        $inTransitCount = Shipment::whereIn('status', ['IN_TRANSIT', 'In Transit'])->count();
        $deliveredCount = Shipment::whereIn('status', ['DELIVERED', 'Delivered'])->count();
        $delayedCount = Shipment::where(function ($q) {
            $q->where('is_delayed', true)
                ->orWhere(function ($sub) {
                    $sub->whereNotIn('status', ['DELIVERED', 'Delivered'])
                        ->whereDate('expected_arrival_date', '<', now()->toDateString());
                });
        })->count();
        $openExceptionsCount = Schema::hasTable('shipment_exceptions')
            ? ShipmentException::whereIn('status', ['OPEN', 'INVESTIGATING'])->count()
            : 0;
        $delayRate = $totalShipments > 0 ? round(($delayedCount / $totalShipments) * 100, 1) : 0.0;
        $exceptionShipmentsCount = Schema::hasTable('shipment_exceptions')
            ? Shipment::whereHas('exceptions')->count()
            : 0;
        $exceptionRate = $totalShipments > 0 ? round(($exceptionShipmentsCount / $totalShipments) * 100, 1) : 0.0;

        $statusCounts = [
            Shipment::whereIn('status', ['CREATED', 'Created'])->count(),
            Shipment::whereIn('status', ['BOOKED', 'Booked'])->count(),
            Shipment::whereIn('status', ['PICKED_UP', 'Picked Up'])->count(),
            $inTransitCount,
            $deliveredCount,
        ];

        $carrierBreakdown = Shipment::select('carrier_id', DB::raw('COUNT(*) as total'))
            ->with('carrier')
            ->groupBy('carrier_id')
            ->get()
            ->map(fn ($row) => [
                'name' => $row->carrier?->name ?? 'Unknown',
                'total' => (int) $row->total,
            ]);

        $auditLogs = collect();
        if (Schema::hasTable('audit_logs')) {
            $auditQuery = AuditLog::with('user')->latest();
            if ($request->filled('audit_entity')) {
                $auditQuery->where('target_entity', $request->audit_entity);
            }
            if ($request->filled('audit_action')) {
                $auditQuery->where('action', $request->audit_action);
            }
            $auditLogs = $auditQuery->paginate(10, ['*'], 'audit_page')->withQueryString();
        }

        return view('admin.dashboard', compact(
            'totalUsers',
            'totalOperators',
            'totalCustomers',
            'totalCarriers',
            'totalLocations',
            'totalShipments',
            'inTransitCount',
            'deliveredCount',
            'delayedCount',
            'openExceptionsCount',
            'delayRate',
            'exceptionRate',
            'statusCounts',
            'carrierBreakdown',
            'auditLogs'
        ));
    }

    public function changeLanguage(string $locale): RedirectResponse
    {
        if (in_array($locale, ['id', 'en'], true)) {
            session(['locale' => $locale]);
        }

        return redirect()->back();
    }
}
