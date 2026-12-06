<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ShipmentExceptionController extends Controller
{
    public function __construct(private ExceptionService $exceptionService)
    {
    }

    public function store(Request $request, int $shipmentId): RedirectResponse
    {
        $types = implode(',', config('cargotrace.exception_types', []));
        $severities = implode(',', config('cargotrace.exception_severities', []));

        $validated = $request->validate([
            'exception_type' => "required|in:{$types}",
            'description' => 'required|string|max:1000',
            'severity' => "required|in:{$severities}",
        ]);

        $shipment = Shipment::findOrFail($shipmentId);
        $this->exceptionService->reportException($shipment, $validated, (int) Auth::id());

        return redirect()->back()->with('success', 'Kendala pengiriman berhasil dicatat.');
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $statuses = implode(',', config('cargotrace.exception_statuses', []));

        $validated = $request->validate([
            'status' => "required|in:{$statuses}",
            'resolution_notes' => 'nullable|string|max:1000',
        ]);

        $exception = ShipmentException::with('shipment')->findOrFail($id);
        $this->exceptionService->updateStatus(
            $exception,
            $validated['status'],
            $validated['resolution_notes'] ?? null,
            (int) Auth::id()
        );

        return redirect()->back()->with('success', 'Status exception berhasil diperbarui menjadi '.$validated['status'].'.');
    }
}
