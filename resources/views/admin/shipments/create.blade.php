@extends('layouts.app')

@section('title', session('locale', 'id') == 'en' ? 'Add Shipment - CargoTrace Admin' : 'Tambah Pengiriman - CargoTrace Admin')
@section('portal_label', 'Administrator Portal')

@section('content')
    @php $locale = session('locale', 'id'); @endphp

    <div class="max-w-3xl mx-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="border-b border-slate-100 pb-4 flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-navy-900">
                        {{ $locale === 'en' ? 'New Shipment Form' : 'Form Tambah Shipment Baru' }}
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Create a shipment order with initial status CREATED.' : 'Buat pengiriman baru dengan status awal CREATED.' }}</p>
                </div>
                <a href="{{ route('admin.shipments.index') }}" class="text-xs font-semibold text-navy-700 hover:text-navy-900">
                    ← {{ $locale === 'en' ? 'Back' : 'Kembali' }}
                </a>
            </div>

            <form action="{{ route('admin.shipments.store') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                        {{ $locale === 'en' ? 'Tracking Number' : 'Nomor Resi (Tracking Number)' }}
                    </label>
                    <input type="text" name="shipment_number" value="{{ old('shipment_number') }}" placeholder="Contoh: CRG-2026-9988" required
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm font-mono uppercase focus:outline-none focus:border-navy-700">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'Customer / User' : 'Customer / Pengguna' }}
                        </label>
                        <select name="user_id" required class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm text-slate-800 focus:outline-none focus:border-navy-700">
                            <option value="">{{ $locale === 'en' ? 'Select Customer' : 'Pilih Customer' }}</option>
                            @foreach($customers ?? [] as $cust)
                                <option value="{{ $cust->id }}" {{ old('user_id') == $cust->id ? 'selected' : '' }}>{{ $cust->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'Carrier (Shipping Line)' : 'Carrier (Armada/Pelayaran)' }}
                        </label>
                        <select name="carrier_id" required class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm text-slate-800 focus:outline-none focus:border-navy-700">
                            <option value="">{{ $locale === 'en' ? 'Select Carrier' : 'Pilih Carrier' }}</option>
                            @foreach($carriers ?? [] as $carrier)
                                <option value="{{ $carrier->id }}" {{ old('carrier_id') == $carrier->id ? 'selected' : '' }}>{{ $carrier->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'Origin Location' : 'Lokasi Asal (Origin)' }}
                        </label>
                        <select name="origin_location_id" required class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm text-slate-800 focus:outline-none focus:border-navy-700">
                            <option value="">{{ $locale === 'en' ? 'Select Origin' : 'Pilih Asal' }}</option>
                            @foreach($locations ?? [] as $loc)
                                <option value="{{ $loc->id }}" {{ old('origin_location_id') == $loc->id ? 'selected' : '' }}>{{ $loc->name }} ({{ $loc->city }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'Destination Location' : 'Lokasi Tujuan (Destination)' }}
                        </label>
                        <select name="destination_location_id" required class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm text-slate-800 focus:outline-none focus:border-navy-700">
                            <option value="">{{ $locale === 'en' ? 'Select Destination' : 'Pilih Tujuan' }}</option>
                            @foreach($locations ?? [] as $loc)
                                <option value="{{ $loc->id }}" {{ old('destination_location_id') == $loc->id ? 'selected' : '' }}>{{ $loc->name }} ({{ $loc->city }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'Cargo Type' : 'Tipe Kargo' }}
                        </label>
                        <input type="text" name="cargo_type" value="{{ old('cargo_type') }}" placeholder="Contoh: Elektronik" required
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'Weight (KG)' : 'Berat (KG)' }}
                        </label>
                        <input type="number" step="0.1" name="weight" value="{{ old('weight') }}" placeholder="10.5" required
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            Volume (M³)
                        </label>
                        <input type="number" step="0.1" name="volume" value="{{ old('volume') }}" placeholder="1.2" required
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'Departure Date' : 'Estimasi Berangkat' }}
                        </label>
                        <input type="date" name="expected_departure_date" value="{{ old('expected_departure_date', date('Y-m-d')) }}" required
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'Estimated Time of Arrival (ETA)' : 'Estimasi Tiba (ETA)' }}
                        </label>
                        <input type="date" name="expected_arrival_date" value="{{ old('expected_arrival_date', date('Y-m-d', strtotime('+5 days'))) }}" required
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                    </div>
                </div>

                <div class="pt-4 flex justify-end gap-3 border-t border-slate-100">
                    <a href="{{ route('admin.shipments.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-5 py-2.5 rounded-xl text-sm font-semibold transition">
                        {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                    </a>
                    <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white px-6 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition">
                        {{ $locale === 'en' ? 'Save Shipment' : 'Simpan Shipment' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
