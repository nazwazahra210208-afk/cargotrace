@extends('layouts.app')

@section('title', session('locale', 'id') == 'en' ? 'Add Location - CargoTrace Admin' : 'Tambah Lokasi - CargoTrace Admin')
@section('portal_label', 'Administrator Portal')

@section('content')
    @php $locale = session('locale', 'id'); @endphp

    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="border-b border-slate-100 pb-4 flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-navy-900">
                        {{ $locale === 'en' ? 'New Location Form' : 'Formulir Tambah Lokasi Baru' }}
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Register a port or hub with optional auto-geocoding.' : 'Daftarkan pelabuhan atau hub baru (koordinat otomatis jika dikosongkan).' }}</p>
                </div>
                <a href="{{ route('admin.locations.index') }}" class="text-xs font-semibold text-navy-700 hover:text-navy-900">
                    ← {{ $locale === 'en' ? 'Back' : 'Kembali' }}
                </a>
            </div>

            <form action="{{ route('admin.locations.store') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                        {{ $locale === 'en' ? 'Location / Warehouse / Port Name' : 'Nama Lokasi / Gudang / Pelabuhan' }}
                    </label>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="{{ $locale === 'en' ? 'e.g., Tanjung Priok Cargo Hub' : 'Contoh: Tanjung Priok Cargo Hub' }}" required
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'City' : 'Kota' }}
                        </label>
                        <input type="text" name="city" value="{{ old('city') }}" placeholder="{{ $locale === 'en' ? 'e.g., Jakarta' : 'Contoh: Jakarta' }}" required
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            {{ $locale === 'en' ? 'Country' : 'Negara' }}
                        </label>
                        <input type="text" name="country" value="{{ old('country') }}" placeholder="{{ $locale === 'en' ? 'e.g., Indonesia' : 'Contoh: Indonesia' }}" required
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            Latitude (Opsional — Auto Geocode)
                        </label>
                        <input type="number" step="0.000001" name="latitude" value="{{ old('latitude') }}" placeholder="-6.1054"
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm font-mono focus:outline-none focus:border-navy-700">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                            Longitude (Opsional — Auto Geocode)
                        </label>
                        <input type="number" step="0.000001" name="longitude" value="{{ old('longitude') }}" placeholder="106.8856"
                            class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm font-mono focus:outline-none focus:border-navy-700">
                    </div>
                </div>
                <p class="text-xs text-slate-500">
                    Jika Latitude/Longitude dikosongkan, sistem akan mencarinya otomatis melalui Geocoding API (OpenStreetMap Nominatim).
                </p>

                <div class="pt-4 flex justify-end gap-3 border-t border-slate-100">
                    <a href="{{ route('admin.locations.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-5 py-2.5 rounded-xl text-sm font-semibold transition">
                        {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                    </a>
                    <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white px-6 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition">
                        {{ $locale === 'en' ? 'Save Location' : 'Simpan Lokasi' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
