@extends('layouts.app')

@section('title', session('locale', 'id') == 'en' ? 'Shipment Data - CargoTrace Admin' : 'Data Pengiriman - CargoTrace Admin')
@section('portal_label', 'Administrator Portal')

@section('content')
    @php $locale = session('locale', 'id'); @endphp

    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-4 border-l-4 border-l-navy-900">
        <div>
            <h1 class="text-2xl font-extrabold text-navy-900 tracking-tight">
                {{ $locale === 'en' ? 'All Shipment Data' : 'Semua Data Pengiriman' }}
            </h1>
            <p class="text-sm text-slate-600 mt-1">
                {{ $locale === 'en' ? 'Search, filter, monitor ETA delays, and manage shipments across all customers.' : 'Cari, filter, pantau keterlambatan ETA, dan kelola pengiriman seluruh pelanggan.' }}
            </p>
        </div>

        <a href="{{ route('admin.shipments.create') }}" class="inline-flex items-center gap-2 bg-navy-900 hover:bg-navy-800 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition shrink-0">
            <span>+</span>
            <span>{{ $locale === 'en' ? 'Add Shipment' : 'Tambah Shipment' }}</span>
        </a>
    </section>

    <!-- Filter Bar -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <form method="GET" action="{{ route('admin.shipments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Resi / Cargo..." class="rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:border-navy-700">

            <select name="status" class="rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3 py-2.5 text-sm focus:outline-none focus:border-navy-700">
                <option value="">Semua Status</option>
                @foreach(config('cargotrace.statuses', ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED']) as $st)
                    <option value="{{ $st }}" {{ strtoupper(str_replace(' ', '_', (string) request('status'))) === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>

            <select name="carrier_id" class="rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3 py-2.5 text-sm focus:outline-none focus:border-navy-700">
                <option value="">Semua Carrier</option>
                @foreach($carriers ?? [] as $car)
                    <option value="{{ $car->id }}" {{ request('carrier_id') == $car->id ? 'selected' : '' }}>{{ $car->name }}</option>
                @endforeach
            </select>

            <select name="delayed" class="rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3 py-2.5 text-sm focus:outline-none focus:border-navy-700">
                <option value="">Semua ETA</option>
                <option value="1" {{ request('delayed') === '1' ? 'selected' : '' }}>Delayed Only</option>
                <option value="0" {{ request('delayed') === '0' ? 'selected' : '' }}>On Time Only</option>
            </select>

            <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3 py-2.5 text-sm focus:outline-none focus:border-navy-700">

            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-navy-900 hover:bg-navy-800 text-white rounded-xl px-4 py-2.5 text-sm font-semibold transition">Filter</button>
                <a href="{{ route('admin.shipments.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl px-3.5 py-2.5 text-sm font-semibold">Reset</a>
            </div>
        </form>
    </section>

    <!-- Table -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-navy-900 text-white text-xs uppercase tracking-wider">
                        <th class="px-5 py-3.5 font-semibold">Tracking Number</th>
                        <th class="px-5 py-3.5 font-semibold">{{ $locale === 'en' ? 'Route (Origin → Destination)' : 'Rute (Asal → Tujuan)' }}</th>
                        <th class="px-5 py-3.5 font-semibold">Status</th>
                        <th class="px-5 py-3.5 font-semibold">ETA / Delay</th>
                        <th class="px-5 py-3.5 font-semibold text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-slate-700 divide-y divide-slate-100">
                    @forelse($shipments ?? [] as $shipment)
                        @php
                            $resi = $shipment->shipment_number ?? '-';
                            $st = strtoupper(str_replace(' ', '_', $shipment->status ?? 'CREATED'));
                            $pillClass = match ($st) {
                                'DELIVERED' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                'IN_TRANSIT' => 'bg-navy-50 text-navy-900 border-navy-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-navy-50/40 transition">
                            <td class="px-5 py-4">
                                <div class="font-mono text-xs font-bold text-navy-900">{{ $resi }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ $shipment->user->name ?? '-' }} • {{ $shipment->carrier->name ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-4 font-medium text-slate-900">
                                {{ $shipment->originLocation->name ?? '-' }}
                                <span class="text-navy-600 mx-1">→</span>
                                {{ $shipment->destinationLocation->name ?? '-' }}
                            </td>
                            <td class="px-5 py-4 space-y-1">
                                <span class="inline-flex px-2.5 py-1 rounded-md text-xs font-mono font-semibold border {{ $pillClass }}">
                                    {{ $st }}
                                </span>
                                @if(($shipment->open_exceptions_count ?? 0) > 0)
                                    <div>
                                        <span class="inline-flex bg-amber-50 text-amber-800 border border-amber-200 px-2 py-0.5 rounded text-[11px] font-semibold">
                                            ⚠ {{ $shipment->open_exceptions_count }} Exception
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-600 space-y-1">
                                <div class="font-mono">{{ $shipment->expected_arrival_date ?? '-' }}</div>
                                @if($shipment->is_delayed)
                                    <span class="inline-flex bg-rose-50 text-rose-700 border border-rose-200 px-2 py-0.5 rounded text-[10px] font-bold">
                                        DELAYED (+{{ $shipment->delay_hours }}h • {{ $shipment->delay_severity }})
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.shipments.show', $shipment->id) }}" class="bg-navy-50 hover:bg-navy-100 text-navy-900 border border-navy-200 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                        Detail
                                    </a>
                                    <a href="{{ route('admin.shipments.edit', $shipment->id) }}" class="bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                        Edit
                                    </a>
                                    <form action="{{ route('admin.shipments.destroy', $shipment->id) }}" method="POST" onsubmit="return confirm('{{ $locale === 'en' ? 'Are you sure you want to delete this shipment?' : 'Yakin ingin menghapus pengiriman ini?' }}');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                            {{ $locale === 'en' ? 'Delete' : 'Hapus' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400 text-sm">
                                {{ $locale === 'en' ? 'No shipment data recorded in the system.' : 'Belum ada data pengiriman yang sesuai filter.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($shipments, 'links'))
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/60">
                {{ $shipments->links() }}
            </div>
        @endif
    </section>
@endsection
