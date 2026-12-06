@extends('layouts.app')

@section('title', session('locale', 'id') == 'en' ? 'Location Management - CargoTrace Admin' : 'Kelola Lokasi - CargoTrace Admin')
@section('portal_label', 'Administrator Portal')

@section('content')
    @php $locale = session('locale', 'id'); @endphp

    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-4 border-l-4 border-l-navy-900">
        <div>
            <h1 class="text-2xl font-extrabold text-navy-900 tracking-tight">
                {{ $locale === 'en' ? 'Hub / Port Locations' : 'Daftar Lokasi Hub / Pelabuhan' }}
            </h1>
            <p class="text-sm text-slate-600 mt-1">
                {{ $locale === 'en' ? 'Manage origin and destination coordinates for shipment routes.' : 'Kelola titik lokasi asal dan tujuan beserta koordinat rute.' }}
            </p>
        </div>

        <a href="{{ route('admin.locations.create') }}" class="inline-flex items-center gap-2 bg-navy-900 hover:bg-navy-800 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition shrink-0">
            <span>+</span>
            <span>{{ $locale === 'en' ? 'Add Location' : 'Tambah Lokasi' }}</span>
        </a>
    </section>

    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-navy-900 text-white text-xs uppercase tracking-wider">
                        <th class="px-5 py-3.5 font-semibold">ID</th>
                        <th class="px-5 py-3.5 font-semibold">{{ $locale === 'en' ? 'Location / Port Name' : 'Nama Lokasi / Pelabuhan' }}</th>
                        <th class="px-5 py-3.5 font-semibold">{{ $locale === 'en' ? 'City' : 'Kota' }}</th>
                        <th class="px-5 py-3.5 font-semibold">{{ $locale === 'en' ? 'Country' : 'Negara' }}</th>
                        <th class="px-5 py-3.5 font-semibold">Coordinates</th>
                        <th class="px-5 py-3.5 font-semibold text-center">{{ $locale === 'en' ? 'Actions' : 'Aksi' }}</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-slate-700 divide-y divide-slate-100">
                    @forelse($locations ?? [] as $location)
                        <tr class="hover:bg-navy-50/40 transition">
                            <td class="px-5 py-4 font-mono text-xs text-navy-900 font-bold">#{{ $location->id }}</td>
                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $location->name }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $location->city }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $location->country }}</td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-500">
                                @if($location->latitude !== null && $location->longitude !== null)
                                    {{ $location->latitude }}, {{ $location->longitude }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                <form action="{{ route('admin.locations.destroy', $location->id) }}" method="POST" onsubmit="return confirm('{{ $locale === 'en' ? 'Are you sure you want to delete this location?' : 'Yakin ingin menghapus lokasi ini?' }}');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                        {{ $locale === 'en' ? 'Delete' : 'Hapus' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400 text-sm">
                                {{ $locale === 'en' ? 'No locations registered yet.' : 'Belum ada data lokasi yang terdaftar.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
