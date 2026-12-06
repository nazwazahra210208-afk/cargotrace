@extends('layouts.app')

@section('title', session('locale', 'id') == 'en' ? 'Edit Shipment - CargoTrace Admin' : 'Edit Pengiriman - CargoTrace Admin')
@section('portal_label', 'Administrator Portal')

@section('content')
    @php $locale = session('locale', 'id'); @endphp

    <div class="max-w-3xl mx-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="border-b border-slate-100 pb-4 flex items-start justify-between gap-4">
                <div>
                    <span class="text-xs font-mono font-bold bg-navy-900 text-white px-3 py-1 rounded-lg">
                        {{ $shipment->shipment_number }}
                    </span>
                    <h1 class="text-2xl font-extrabold text-navy-900 mt-3">
                        {{ $locale === 'en' ? 'Update Shipment Details' : 'Perbarui Data Pengiriman' }}
                    </h1>
                    <p class="text-slate-600 text-sm mt-1">
                        {{ $shipment->originLocation->name ?? '-' }} → {{ $shipment->destinationLocation->name ?? '-' }}
                    </p>
                </div>
                <a href="{{ route('admin.shipments.index') }}" class="text-xs font-semibold text-navy-700 hover:text-navy-900">
                    ← {{ $locale === 'en' ? 'Back' : 'Kembali' }}
                </a>
            </div>

            <form action="{{ route('admin.shipments.update', $shipment->id) }}" method="POST" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                        {{ $locale === 'en' ? 'Cargo Type' : 'Jenis Muatan (Cargo Type)' }}
                    </label>
                    <input type="text" name="cargo_type" value="{{ old('cargo_type', $shipment->cargo_type) }}" required
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm font-medium text-slate-800 focus:outline-none focus:border-navy-700">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'Cargo Weight (kg)' : 'Berat Muatan (kg)' }}
                        </label>
                        <input type="number" step="0.01" min="0.1" name="weight" value="{{ old('weight', $shipment->weight) }}" required
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm font-medium text-slate-800 focus:outline-none focus:border-navy-700">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            Expected Arrival Date (ETA)
                        </label>
                        <input type="date" name="expected_arrival_date" value="{{ old('expected_arrival_date', $shipment->expected_arrival_date) }}"
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm font-medium text-slate-800 focus:outline-none focus:border-navy-700">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                        Status <span class="text-xs font-normal text-slate-500 normal-case">(Current: {{ $normalizedStatus ?? $shipment->status }})</span>
                    </label>
                    <select name="status" required
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm font-bold text-navy-900 focus:outline-none focus:border-navy-700">
                        <option value="{{ $normalizedStatus ?? $shipment->status }}" selected>{{ $normalizedStatus ?? $shipment->status }} (Keep Current)</option>
                        @foreach($allowedNextStatuses ?? [] as $nextStatus)
                            <option value="{{ $nextStatus }}">{{ $nextStatus }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <a href="{{ route('admin.shipments.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold transition">
                        {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                    </a>
                    <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white px-6 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition">
                        {{ $locale === 'en' ? 'Save Changes' : 'Simpan Perubahan' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
