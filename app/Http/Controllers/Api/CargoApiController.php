<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\EtaService;
use App\Services\ExceptionService;
use App\Services\GeocodingService;
use App\Services\NotificationService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CargoApiController extends Controller
{
    public function __construct(
        private ShipmentService $shipmentService,
        private TrackingService $trackingService,
        private EtaService $etaService,
        private ExceptionService $exceptionService,
        private NotificationService $notificationService,
        private AuditLogService $auditLogService,
        private GeocodingService $geocodingService,
    ) {
    }

    private function authenticateUser(Request $request): ?User
    {
        $token = $request->bearerToken();
        if (empty($token)) {
            return null;
        }

        return User::where('api_token', hash('sha256', $token))->first();
    }

    /**
     * POST /api/register
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        $plainToken = Str::random(60);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'customer',
        ]);

        $user->forceFill([
            'api_token' => hash('sha256', $plainToken),
        ])->save();

        return response()->json([
            'message' => 'Registration successful.',
            'token' => $plainToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ], 201);
    }

    /**
     * POST /api/login
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        $plainToken = Str::random(60);
        $user->forceFill([
            'api_token' => hash('sha256', $plainToken),
        ])->save();

        return response()->json([
            'message' => 'Login successful.',
            'token' => $plainToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ], 200);
    }

    /**
     * POST /api/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $user->forceFill(['api_token' => null])->save();

        return response()->json(['message' => 'Logged out successfully.'], 200);
    }

    /**
     * GET /api/user
     */
    public function user(Request $request): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ], 200);
    }

    /**
     * GET /api/shipments
     */
    public function shipmentsIndex(Request $request): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $perPage = min(50, max(1, (int) $request->input('per_page', 10)));
        $shipments = $this->shipmentService->filterAndPaginate($request->all(), $user, $perPage);

        return response()->json($shipments, 200);
    }

    /**
     * POST /api/shipments
     */
    public function shipmentsStore(Request $request): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        if (! in_array($user->role, ['admin', 'operator'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'shipment_number' => 'required|string|unique:shipments,shipment_number',
            'user_id' => 'required|exists:users,id',
            'carrier_id' => 'required|exists:carriers,id',
            'origin_location_id' => 'required|exists:locations,id',
            'destination_location_id' => 'required|exists:locations,id|different:origin_location_id',
            'cargo_type' => 'required|string|max:255',
            'weight' => 'required|numeric|min:0.1',
            'volume' => 'required|numeric|min:0.01',
            'expected_departure_date' => 'required|date',
            'expected_arrival_date' => 'required|date|after_or_equal:expected_departure_date',
            'estimated_arrival_at' => 'nullable|date',
            'items' => 'nullable|array',
            'items.*.item_name' => 'required_with:items|string|max:255',
            'items.*.sku' => 'nullable|string|max:100',
            'items.*.quantity' => 'nullable|integer|min:1',
            'items.*.weight' => 'nullable|numeric|min:0.01',
            'items.*.volume' => 'nullable|numeric|min:0.01',
            'items.*.description' => 'nullable|string|max:500',
        ]);

        $shipment = $this->shipmentService->createShipment($validated, $user->id);

        return response()->json([
            'message' => 'Shipment created.',
            'data' => $shipment,
        ], 201);
    }

    /**
     * GET /api/shipments/{id}
     */
    public function shipmentsShow(Request $request, int $id): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $shipment = Shipment::with([
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents.creator',
            'exceptions',
        ])->find($id);

        if (! $shipment) {
            return response()->json(['message' => 'Shipment not found.'], 404);
        }

        if ($user->role === 'customer' && (int) $shipment->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json([
            'data' => $shipment,
            'eta_evaluation' => $this->etaService->evaluate($shipment),
        ], 200);
    }

    /**
     * PUT/PATCH /api/shipments/{id}
     */
    public function shipmentsUpdate(Request $request, int $id): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        if (! in_array($user->role, ['admin', 'operator'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $shipment = Shipment::find($id);
        if (! $shipment) {
            return response()->json(['message' => 'Shipment not found.'], 404);
        }

        $validated = $request->validate([
            'status' => 'sometimes|string',
            'cargo_type' => 'sometimes|string|max:255',
            'weight' => 'sometimes|numeric|min:0.1',
            'volume' => 'sometimes|numeric|min:0.01',
            'expected_arrival_date' => 'sometimes|date',
            'estimated_arrival_at' => 'sometimes|nullable|date',
        ]);

        $updated = $this->shipmentService->updateShipment($shipment, $validated, $user->id);

        return response()->json([
            'message' => 'Shipment updated.',
            'data' => $updated,
            'eta_evaluation' => $this->etaService->evaluate($updated),
        ], 200);
    }

    /**
     * DELETE /api/shipments/{id}
     */
    public function shipmentsDestroy(Request $request, int $id): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        if ($user->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $shipment = Shipment::find($id);
        if (! $shipment) {
            return response()->json(['message' => 'Shipment not found.'], 404);
        }

        $this->shipmentService->deleteShipment($shipment, $user->id);

        return response()->json(['message' => 'Shipment deleted.'], 200);
    }

    /**
     * GET /api/shipments/{id}/tracking
     */
    public function trackingIndex(Request $request, int $id): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $shipment = Shipment::with('trackingEvents.creator')->find($id);
        if (! $shipment) {
            return response()->json(['message' => 'Shipment not found.'], 404);
        }
        if ($user->role === 'customer' && (int) $shipment->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json(['data' => $shipment->trackingEvents], 200);
    }

    /**
     * POST /api/shipments/{id}/tracking
     */
    public function trackingStore(Request $request, int $id): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        if (! in_array($user->role, ['admin', 'operator'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $shipment = Shipment::find($id);
        if (! $shipment) {
            return response()->json(['message' => 'Shipment not found.'], 404);
        }

        $validated = $request->validate([
            'title' => 'required_without:status|nullable|string|max:255',
            'status' => 'required_without:title|nullable|string|max:255',
            'location_name' => 'nullable|string|max:255',
            'location_description' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'occurred_at' => 'nullable|date',
            'estimated_arrival_at' => 'nullable|date',
            'description' => 'nullable|string',
        ]);

        $event = $this->trackingService->addEvent($shipment, $validated, $user->id);

        return response()->json([
            'message' => 'Tracking event recorded.',
            'data' => $event,
        ], 201);
    }

    /**
     * GET /api/carriers
     */
    public function carriersIndex(Request $request): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return response()->json(['data' => Carrier::orderBy('name')->get()], 200);
    }

    /**
     * POST /api/carriers
     */
    public function carriersStore(Request $request): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        if ($user->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:carriers,code',
            'contact_number' => 'nullable|string|max:50',
        ]);

        $carrier = Carrier::create([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'contact_number' => $validated['contact_number'] ?? null,
        ]);

        $this->auditLogService->record($user->id, 'CREATE', 'Carrier', "API: Menambah carrier {$carrier->name} ({$carrier->code}).");

        return response()->json(['message' => 'Carrier created.', 'data' => $carrier], 201);
    }

    /**
     * GET /api/locations
     */
    public function locationsIndex(Request $request): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return response()->json(['data' => Location::orderBy('name')->get()], 200);
    }

    /**
     * POST /api/locations
     */
    public function locationsStore(Request $request): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        if ($user->role !== 'admin') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'country' => 'required|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $lat = $validated['latitude'] ?? null;
        $lon = $validated['longitude'] ?? null;
        if ($lat === null || $lon === null) {
            $geo = $this->geocodingService->geocode("{$validated['city']}, {$validated['country']}");
            if ($geo !== null) {
                $lat = $lat ?? $geo['latitude'];
                $lon = $lon ?? $geo['longitude'];
            }
        }

        $location = Location::create([
            'name' => $validated['name'],
            'city' => $validated['city'],
            'country' => $validated['country'],
            'latitude' => $lat,
            'longitude' => $lon,
        ]);

        $this->auditLogService->record($user->id, 'CREATE', 'Location', "API: Menambah lokasi {$location->name}.");

        return response()->json(['message' => 'Location created.', 'data' => $location], 201);
    }

    /**
     * GET /api/shipments/{id}/exceptions
     */
    public function exceptionsIndex(Request $request, int $id): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $shipment = Shipment::with('exceptions')->find($id);
        if (! $shipment) {
            return response()->json(['message' => 'Shipment not found.'], 404);
        }
        if ($user->role === 'customer' && (int) $shipment->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json(['data' => $shipment->exceptions], 200);
    }

    /**
     * POST /api/shipments/{id}/exceptions
     */
    public function exceptionsStore(Request $request, int $id): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        if (! in_array($user->role, ['admin', 'operator'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $shipment = Shipment::find($id);
        if (! $shipment) {
            return response()->json(['message' => 'Shipment not found.'], 404);
        }

        $types = implode(',', config('cargotrace.exception_types', []));
        $severities = implode(',', config('cargotrace.exception_severities', []));

        $validated = $request->validate([
            'exception_type' => "required|in:{$types}",
            'description' => 'required|string|max:1000',
            'severity' => "required|in:{$severities}",
        ]);

        $exception = $this->exceptionService->reportException($shipment, $validated, $user->id);

        return response()->json(['message' => 'Exception recorded.', 'data' => $exception], 201);
    }

    /**
     * PATCH /api/exceptions/{id}
     */
    public function exceptionsResolve(Request $request, int $id): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        if (! in_array($user->role, ['admin', 'operator'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $exception = ShipmentException::with('shipment')->find($id);
        if (! $exception) {
            return response()->json(['message' => 'Exception not found.'], 404);
        }

        $statuses = implode(',', config('cargotrace.exception_statuses', []));
        $targetStatus = $request->input('status');
        if ($targetStatus === null && $request->has('resolved')) {
            $targetStatus = $request->boolean('resolved') ? 'RESOLVED' : 'OPEN';
        }
        $targetStatus = $targetStatus ?? 'RESOLVED';

        $request->merge(['status' => $targetStatus]);
        $validated = $request->validate([
            'status' => "required|in:{$statuses}",
            'resolution_notes' => 'nullable|string|max:1000',
        ]);

        $updated = $this->exceptionService->updateStatus(
            $exception,
            $validated['status'],
            $validated['resolution_notes'] ?? null,
            $user->id
        );

        return response()->json(['message' => 'Exception updated.', 'data' => $updated], 200);
    }

    /**
     * GET /api/notifications
     */
    public function notificationsIndex(Request $request): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return response()->json([
            'unread_count' => $this->notificationService->unreadCountFor($user->id),
            'data' => $this->notificationService->recentFor($user->id, 20),
        ], 200);
    }

    /**
     * PATCH /api/notifications/{id}/read
     */
    public function notificationsMarkRead(Request $request, int $id): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $notification = AppNotification::find($id);
        if (! $notification) {
            return response()->json(['message' => 'Notification not found.'], 404);
        }
        if ((int) $notification->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $updated = $this->notificationService->markAsRead($notification);

        return response()->json(['message' => 'Notification marked as read.', 'data' => $updated], 200);
    }

    /**
     * GET /api/dashboard/metrics
     */
    public function dashboardMetrics(Request $request): JsonResponse
    {
        $user = $this->authenticateUser($request);
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $query = Shipment::query();
        if ($user->role === 'customer') {
            $query->where('user_id', $user->id);
        }

        $total = (clone $query)->count();
        $inTransit = (clone $query)->whereIn('status', ['IN_TRANSIT', 'In Transit'])->count();
        $delivered = (clone $query)->whereIn('status', ['DELIVERED', 'Delivered'])->count();
        $delayed = (clone $query)->where('is_delayed', true)->count();

        $exceptionsQuery = ShipmentException::whereIn('status', ['OPEN', 'INVESTIGATING']);
        if ($user->role === 'customer') {
            $exceptionsQuery->whereHas('shipment', fn ($q) => $q->where('user_id', $user->id));
        }

        return response()->json([
            'data' => [
                'total_shipments' => $total,
                'in_transit' => $inTransit,
                'delivered' => $delivered,
                'delayed' => $delayed,
                'open_exceptions' => $exceptionsQuery->count(),
                'delay_rate_percent' => $total > 0 ? round(($delayed / $total) * 100, 1) : 0.0,
            ],
        ], 200);
    }
}
