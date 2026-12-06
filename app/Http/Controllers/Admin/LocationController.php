<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\AuditLogService;
use App\Services\GeocodingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(
        private GeocodingService $geocodingService,
        private AuditLogService $auditLogService,
    ) {
    }

    public function index(): View
    {
        $locations = Location::orderBy('name')->get();

        return view('admin.locations.index', compact('locations'));
    }

    public function create(): View
    {
        return view('admin.locations.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'country' => 'required|string|max:100',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $latitude = $validated['latitude'] ?? null;
        $longitude = $validated['longitude'] ?? null;

        if ($latitude === null || $longitude === null) {
            $geocoded = $this->geocodingService->geocode("{$validated['city']}, {$validated['country']}");
            if ($geocoded !== null) {
                $latitude = $latitude ?? $geocoded['latitude'];
                $longitude = $longitude ?? $geocoded['longitude'];
            }
        }

        $location = Location::create([
            'name' => $validated['name'],
            'city' => $validated['city'],
            'country' => $validated['country'],
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);

        $this->auditLogService->record(Auth::id(), 'CREATE', 'Location', "Menambah lokasi {$location->name} ({$location->city}, {$location->country}).");

        return redirect()->route('admin.locations.index')->with('success', 'Lokasi berhasil ditambahkan.');
    }

    public function destroy(Location $location): RedirectResponse
    {
        $label = "{$location->name} ({$location->city})";
        $location->delete();

        $this->auditLogService->record(Auth::id(), 'DELETE', 'Location', "Menghapus lokasi {$label}.");

        return redirect()->route('admin.locations.index')->with('success', 'Lokasi berhasil dihapus.');
    }
}
