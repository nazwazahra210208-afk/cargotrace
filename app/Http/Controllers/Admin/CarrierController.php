<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Carrier;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function __construct(private AuditLogService $auditLogService)
    {
    }

    public function index(): View
    {
        $carriers = Carrier::orderBy('name')->get();

        return view('admin.carriers.index', compact('carriers'));
    }

    public function create(): View
    {
        return view('admin.carriers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:carriers,code|max:50',
            'contact_number' => 'nullable|string|max:50',
        ]);

        $carrier = Carrier::create([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'contact_number' => $validated['contact_number'] ?? null,
        ]);

        $this->auditLogService->record(Auth::id(), 'CREATE', 'Carrier', "Menambah carrier {$carrier->name} ({$carrier->code}).");

        return redirect()->route('admin.carriers.index')->with('success', 'Carrier berhasil ditambahkan.');
    }

    public function destroy(Carrier $carrier): RedirectResponse
    {
        $label = "{$carrier->name} ({$carrier->code})";
        $carrier->delete();

        $this->auditLogService->record(Auth::id(), 'DELETE', 'Carrier', "Menghapus carrier {$label}.");

        return redirect()->route('admin.carriers.index')->with('success', 'Carrier berhasil dihapus.');
    }
}
