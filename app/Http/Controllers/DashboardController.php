<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\NotificationService;
use App\Services\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private ShipmentService $shipmentService,
        private NotificationService $notificationService,
    ) {
    }

    public function index(Request $request): View
    {
        $locale = $request->get('lang', session('locale', 'id'));
        session(['locale' => $locale]);

        $user = Auth::user();
        $notifications = $this->notificationService->recentFor($user->id, 8);
        $unreadNotificationsCount = $this->notificationService->unreadCountFor($user->id);

        if ($user->role === 'customer') {
            $baseQuery = Shipment::where('user_id', $user->id);
            $totalShipments = (clone $baseQuery)->count();
            $inTransitCount = (clone $baseQuery)->whereIn('status', ['IN_TRANSIT', 'In Transit'])->count();
            $deliveredCount = (clone $baseQuery)->whereIn('status', ['DELIVERED', 'Delivered'])->count();
            $delayedCount = (clone $baseQuery)->where(function ($q) {
                $q->where('is_delayed', true)
                    ->orWhere(function ($sub) {
                        $sub->whereNotIn('status', ['DELIVERED', 'Delivered'])
                            ->whereDate('expected_arrival_date', '<', now()->toDateString());
                    });
            })->count();

            $openExceptionsCount = Schema::hasTable('shipment_exceptions')
                ? ShipmentException::whereHas('shipment', fn ($q) => $q->where('user_id', $user->id))
                    ->whereIn('status', ['OPEN', 'INVESTIGATING'])
                    ->count()
                : 0;

            $myShipments = $this->shipmentService->filterAndPaginate($request->all(), $user, 10);
            $carriers = Carrier::orderBy('name')->get();
            $locations = Location::orderBy('name')->get();

            return view('customer.dashboard', compact(
                'totalShipments',
                'inTransitCount',
                'deliveredCount',
                'delayedCount',
                'openExceptionsCount',
                'myShipments',
                'notifications',
                'unreadNotificationsCount',
                'carriers',
                'locations',
                'locale'
            ));
        }

        // Operator / Admin operational dashboard metrics from database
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

        $recentExceptions = Schema::hasTable('shipment_exceptions')
            ? ShipmentException::with('shipment')
                ->whereIn('status', ['OPEN', 'INVESTIGATING'])
                ->latest('detected_at')
                ->take(5)
                ->get()
            : collect();

        $myShipments = $this->shipmentService->filterAndPaginate($request->all(), null, 8);

        return view('operator.dashboard', compact(
            'totalShipments',
            'inTransitCount',
            'deliveredCount',
            'delayedCount',
            'openExceptionsCount',
            'delayRate',
            'exceptionRate',
            'statusCounts',
            'carrierBreakdown',
            'recentExceptions',
            'myShipments',
            'notifications',
            'unreadNotificationsCount',
            'locale'
        ));
    }

    public function markNotificationRead(int $id): RedirectResponse
    {
        $notification = AppNotification::where('user_id', Auth::id())->findOrFail($id);
        $this->notificationService->markAsRead($notification);

        return redirect()->back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllNotificationsRead(): RedirectResponse
    {
        $this->notificationService->markAllAsRead((int) Auth::id());

        return redirect()->back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
