@extends('layouts.app')

@section('title', session('locale', 'id') == 'en' ? 'Add Shipment - CargoTrace' : 'Tambah Pengiriman - CargoTrace')
@section('portal_label', 'Logistics Operator Portal')

@section('content')
    @php $locale = session('locale', 'id'); @endphp

    <div class="max-w-3xl mx-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="border-b border-slate-100 pb-4 flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-navy-900">
                        {{ $locale === 'en' ? 'New Shipment Form' : 'Formulir Tambah Pengiriman Baru' }}
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Register a new cargo shipment order.' : 'Daftarkan pengiriman kargo baru ke dalam sistem.' }}</p>
                </div>
                <a href="{{ url('/shipments') }}" class="text-xs font-semibold text-navy-700 hover:text-navy-900">
                    ← {{ $locale === 'en' ? 'Back' : 'Kembali' }}
                </a>
            </div>

            <form action="{{ url('/shipments') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                        {{ $locale === 'en' ? 'Tracking / Shipment Number' : 'Nomor Resi' }}
                    </label>
                    <input type="text" name="shipment_number" value="{{ old('shipment_number') }}" required placeholder="CONTOH: CRG-2026-010"
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm font-mono uppercase focus:outline-none focus:border-navy-700">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Customer</label>
                        <select name="user_id" required class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                            <option value="">-- Pilih Customer --</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" {{ old('user_id') == $customer->id ? 'selected' : '' }}>
                                    {{ $customer->name }} ({{ $customer->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Carrier</label>
                        <select name="carrier_id" required class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                            <option value="">-- Pilih Carrier --</option>
                            @foreach($carriers as $carrier)
                                <option value="{{ $carrier->id }}" {{ old('carrier_id') == $carrier->id ? 'selected' : '' }}>
                                    {{ $carrier->name }} ({{ $carrier->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'Origin Port' : 'Pelabuhan Asal' }}
                        </label>
                        <select name="origin_location_id" required class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                            <option value="">-- Pilih Pelabuhan Asal --</option>
                            @foreach($locations as $location)
                                <option value="{{ $location->id }}" {{ old('origin_location_id') == $location->id ? 'selected' : '' }}>
                                    {{ $location->name }} ({{ $location->city }}, {{ $location->country }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'Destination Port' : 'Pelabuhan Tujuan' }}
                        </label>
                        <select name="destination_location_id" required class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                            <option value="">-- Pilih Pelabuhan Tujuan --</option>
                            @foreach($locations as $location)
                                <option value="{{ $location->id }}" {{ old('destination_location_id') == $location->id ? 'selected' : '' }}>
                                    {{ $location->name }} ({{ $location->city }}, {{ $location->country }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                        {{ $locale === 'en' ? 'Cargo Type' : 'Jenis Barang (Cargo Type)' }}
                    </label>
                    <input type="text" name="cargo_type" value="{{ old('cargo_type') }}" required placeholder="Contoh: Suku Cadang Mesin"
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'Weight (KG)' : 'Berat Kargo (KG)' }}
                        </label>
                        <input type="number" step="0.01" min="0.1" name="weight" value="{{ old('weight') }}" required placeholder="Contoh: 1250"
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            Volume (M³)
                        </label>
                        <input type="number" step="0.01" min="0.01" name="volume" value="{{ old('volume') }}" required placeholder="Contoh: 15.5"
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'Expected Departure' : 'Estimasi Keberangkatan' }}
                        </label>
                        <input type="date" name="expected_departure_date" value="{{ old('expected_departure_date', date('Y-m-d')) }}" required
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'Expected Arrival (ETA)' : 'Estimasi Tiba (ETA)' }}
                        </label>
                        <input type="date" name="expected_arrival_date" value="{{ old('expected_arrival_date', date('Y-m-d', strtotime('+5 days'))) }}" required
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                    </div>
                </div>

                <div class="flex justify-end items-center gap-3 pt-4 border-t border-slate-100">
                    <a href="{{ url('/shipments') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold transition">
                        {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                    </a>
                    <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white px-6 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition">
                        {{ $locale === 'en' ? 'Save Shipment' : 'Simpan Pengiriman' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
