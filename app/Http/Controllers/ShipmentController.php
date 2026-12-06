<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use App\Services\WeatherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        private ShipmentService $shipmentService,
        private TrackingService $trackingService,
        private EtaService $etaService,
        private WeatherService $weatherService,
    ) {
    }

    /**
     * Operator: paginated & filterable shipment list.
     */
    public function index(Request $request): View
    {
        $shipments = $this->shipmentService->filterAndPaginate($request->all(), null, 10);
        $carriers = Carrier::orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return view('shipments.index', compact('shipments', 'carriers', 'locations'));
    }

    /**
     * Admin: paginated & filterable shipment list.
     */
    public function adminIndex(Request $request): View
    {
        $shipments = $this->shipmentService->filterAndPaginate($request->all(), null, 10);
        $carriers = Carrier::orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return view('admin.shipments.index', compact('shipments', 'carriers', 'locations'));
    }

    /**
     * Shipment detail & tracking timeline view.
     */
    public function track(string $shipmentNumber): View
    {
        $shipment = Shipment::with([
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents.creator',
            'exceptions.reporter',
        ])->where('shipment_number', $shipmentNumber)->firstOrFail();

        if (Auth::check() && Auth::user()->role === 'customer' && (int) $shipment->user_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses shipment ini.');
        }

        return $this->renderTrackingView($shipment);
    }

    /**
     * Authenticated shipment show route (/shipments/{id} & admin.shipments.show).
     */
    public function show(int $id): View
    {
        $shipment = Shipment::with([
            'carrier',
            'originLocation',
            'destinationLocation',
            'items',
            'trackingEvents.creator',
            'exceptions.reporter',
        ])->findOrFail($id);

        if (Auth::check() && Auth::user()->role === 'customer' && (int) $shipment->user_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses shipment ini.');
        }

        return $this->renderTrackingView($shipment);
    }

    private function renderTrackingView(Shipment $shipment): View
    {
        $weather = null;
        if ($shipment->destinationLocation) {
            $weather = $this->weatherService->getWeather(
                $shipment->destinationLocation->latitude,
                $shipment->destinationLocation->longitude
            );
        }

        $delayInfo = $this->etaService->evaluate($shipment);
        $allowedNextStatuses = $this->shipmentService->allowedNextStatuses($shipment->status);

        $latestValidEvent = $shipment->trackingEvents
            ->where('is_exception', false)
            ->last() ?? $shipment->trackingEvents->last();

        $currentLocation = $latestValidEvent?->location_description
            ?? $shipment->originLocation?->name
            ?? '-';

        return view('shipments.track', compact(
            'shipment',
            'weather',
            'delayInfo',
            'allowedNextStatuses',
            'currentLocation'
        ));
    }

    public function search(Request $request): RedirectResponse
    {
        $request->validate([
            'shipment_number' => 'required|string',
        ]);

        $shipmentNumber = strtoupper(trim((string) $request->input('shipment_number')));
        $shipment = Shipment::where('shipment_number', $shipmentNumber)->first();

        if (! $shipment) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Nomor resi '.$shipmentNumber.' tidak ditemukan.');
        }

        if (Auth::check() && Auth::user()->role === 'customer' && (int) $shipment->user_id !== (int) Auth::id()) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Anda tidak memiliki akses untuk melihat resi milik customer lain.');
        }

        return redirect('/track/'.$shipment->shipment_number);
    }

    public function create(): View
    {
        $carriers = Carrier::orderBy('name')->get();
        $locations = Location::orderBy('name')->get();
        $customers = User::where('role', 'customer')->orderBy('name')->get();

        return view('shipments.create', compact('carriers', 'locations', 'customers'));
    }

    public function adminCreate(): View
    {
        $carriers = Carrier::orderBy('name')->get();
        $locations = Location::orderBy('name')->get();
        $customers = User::where('role', 'customer')->orderBy('name')->get();

        return view('admin.shipments.create', compact('carriers', 'locations', 'customers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateShipmentStore($request);
        $this->shipmentService->createShipment($validated, (int) Auth::id());

        return redirect('/shipments')->with('success', 'Pengiriman baru berhasil ditambahkan dengan status CREATED.');
    }

    public function adminStore(Request $request): RedirectResponse
    {
        $validated = $this->validateShipmentStore($request);
        $this->shipmentService->createShipment($validated, (int) Auth::id());

        return redirect()->route('admin.shipments.index')->with('success', 'Data pengiriman berhasil ditambahkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateShipmentStore(Request $request): array
    {
        return $request->validate([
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
    }

    public function operatorUpdateStatus(Request $request, int $id): RedirectResponse
    {
        $shipment = Shipment::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|string',
        ]);

        $updated = $this->shipmentService->transitionStatus($shipment, $validated['status'], (int) Auth::id());

        return redirect()->back()->with('success', 'Status pengiriman berhasil diperbarui menjadi '.$updated->status.'.');
    }

    public function storeTrackingEvent(Request $request, int $id): RedirectResponse
    {
        $shipment = Shipment::findOrFail($id);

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

        $this->trackingService->addEvent($shipment, $validated, (int) Auth::id());

        return redirect()->back()->with('success', 'Tracking event baru berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $shipment = Shipment::findOrFail($id);
        $carriers = Carrier::orderBy('name')->get();
        $locations = Location::orderBy('name')->get();
        $allowedNextStatuses = $this->shipmentService->allowedNextStatuses($shipment->status);
        $normalizedStatus = $this->shipmentService->normalizeStatus($shipment->status);

        return view('admin.shipments.edit', compact('shipment', 'carriers', 'locations', 'allowedNextStatuses', 'normalizedStatus'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $shipment = Shipment::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|string',
            'cargo_type' => 'required|string|max:255',
            'weight' => 'required|numeric|min:0.1',
            'expected_arrival_date' => 'nullable|date',
            'estimated_arrival_at' => 'nullable|date',
        ]);

        $this->shipmentService->updateShipment($shipment, $validated, (int) Auth::id());

        return redirect()->route('admin.shipments.index')->with('success', 'Data pengiriman berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $shipment = Shipment::findOrFail($id);
        $this->shipmentService->deleteShipment($shipment, (int) Auth::id());

        return redirect()->route('admin.shipments.index')->with('success', 'Data pengiriman berhasil dihapus.');
    }
}
