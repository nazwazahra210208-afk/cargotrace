@extends('layouts.app')

@section('title', session('locale', 'id') == 'en' ? 'Customer Dashboard - CargoTrace' : 'Dashboard Customer - CargoTrace')
@section('portal_label', 'Customer Portal')

@section('content')
    @php $locale = session('locale', 'id'); @endphp

    <!-- Welcome & Quick Track Card -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 border-l-4 border-l-navy-900 space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="inline-flex items-center text-xs font-semibold uppercase tracking-wider text-navy-700 bg-navy-50 px-3 py-1 rounded-full border border-navy-100">
                    Customer Shipment Visibility
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-900 tracking-tight">
                    {{ $locale === 'en' ? 'Welcome, ' . (auth()->user()->name ?? 'Customer') : 'Selamat Datang, ' . (auth()->user()->name ?? 'Pelanggan') }}
                </h1>
                <p class="text-sm text-slate-600">
                    {{ $locale === 'en'
                        ? 'Track your cargo status, inspect maritime routes, monitor ETA delays, and review real-time notifications.'
                        : 'Pantau status pengiriman Anda, lihat rute pada peta maritim, cek ketepatan ETA, dan baca notifikasi terkini.' }}
                </p>
            </div>
        </div>

        <form action="{{ url('/track/search') }}" method="POST" class="flex flex-col sm:flex-row gap-3 pt-2 border-t border-slate-100">
            @csrf
            <input
                type="text"
                name="shipment_number"
                required
                placeholder="{{ $locale === 'en' ? 'Enter your tracking number (e.g., CRG-2026-001)' : 'Masukkan nomor resi Anda (contoh: CRG-2026-001)' }}"
                class="flex-1 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm font-mono uppercase focus:outline-none focus:border-navy-700"
            >
            <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white px-6 py-3 rounded-xl text-sm font-semibold shadow-sm transition shrink-0">
                {{ $locale === 'en' ? 'Track Shipment' : 'Lacak Pengiriman' }}
            </button>
        </form>
    </section>

    <!-- Summary KPI Cards -->
    <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        <a href="{{ url('/dashboard#riwayat-pengiriman') }}" class="bg-navy-900 text-white rounded-2xl p-5 shadow-sm hover:bg-navy-800 transition">
            <p class="text-xs font-semibold uppercase tracking-wider text-navy-200">Total Shipments</p>
            <h3 class="text-3xl font-extrabold mt-2">{{ $totalShipments ?? 0 }}</h3>
            <p class="text-xs text-navy-200 mt-1">{{ $locale === 'en' ? 'Show all' : 'Tampilkan semua' }}</p>
        </a>

        <a href="{{ url('/dashboard?status=IN_TRANSIT#riwayat-pengiriman') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-navy-600 transition">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">In Transit</p>
            <h3 class="text-3xl font-extrabold text-navy-700 mt-2">{{ $inTransitCount ?? 0 }}</h3>
            <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'On the way' : 'Dalam perjalanan' }}</p>
        </a>

        <a href="{{ url('/dashboard?status=DELIVERED#riwayat-pengiriman') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-emerald-500 transition">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Delivered</p>
            <h3 class="text-3xl font-extrabold text-emerald-700 mt-2">{{ $deliveredCount ?? 0 }}</h3>
            <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Arrived' : 'Sudah tiba' }}</p>
        </a>

        <a href="{{ url('/dashboard?delayed=1#riwayat-pengiriman') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-rose-400 transition">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Delayed</p>
            <h3 class="text-3xl font-extrabold text-rose-700 mt-2">{{ $delayedCount ?? 0 }}</h3>
            <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Behind ETA' : 'Terlambat' }}</p>
        </a>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm col-span-2 sm:col-span-1">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Active Exceptions</p>
            <h3 class="text-3xl font-extrabold text-amber-700 mt-2">{{ $openExceptionsCount ?? 0 }}</h3>
            <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Under review' : 'Dalam penanganan' }}</p>
        </div>
    </section>

    <!-- In-App Notifications -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap justify-between items-center gap-3">
            <div class="flex items-center gap-2.5">
                <span class="text-base">🔔</span>
                <h3 class="text-base font-bold text-navy-900">
                    {{ $locale === 'en' ? 'Notifications' : 'Notifikasi Pengiriman' }}
                </h3>
                @if(($unreadNotificationsCount ?? 0) > 0)
                    <span class="bg-navy-900 text-white text-[11px] font-bold px-2.5 py-0.5 rounded-full">
                        {{ $unreadNotificationsCount }} {{ $locale === 'en' ? 'Unread' : 'Baru' }}
                    </span>
                @endif
            </div>

            @if(($unreadNotificationsCount ?? 0) > 0)
                <form action="{{ route('notifications.readAll') }}" method="POST">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-navy-700 hover:text-navy-900 hover:underline">
                        {{ $locale === 'en' ? 'Mark all as read' : 'Tandai semua sudah dibaca' }}
                    </button>
                </form>
            @endif
        </div>

        <div class="p-6">
            @if(isset($notifications) && $notifications->count() > 0)
                <div class="space-y-2.5">
                    @foreach($notifications as $notif)
                        <div class="flex flex-wrap justify-between items-center gap-3 p-4 rounded-xl border transition {{ $notif->read_at ? 'bg-slate-50/50 border-slate-200' : 'bg-navy-50/70 border-navy-200' }}">
                            <div class="space-y-0.5">
                                <div class="flex items-center gap-2">
                                    @if(! $notif->read_at)
                                        <span class="w-2 h-2 rounded-full bg-navy-900"></span>
                                    @endif
                                    <p class="text-sm font-bold text-navy-900">{{ $notif->title }}</p>
                                </div>
                                <p class="text-xs text-slate-600">{{ $notif->message }}</p>
                                <p class="text-[11px] font-mono text-slate-400">{{ $notif->created_at?->diffForHumans() }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                @if($notif->shipment)
                                    <a href="{{ url('/track/' . $notif->shipment->shipment_number) }}" class="text-xs font-semibold text-navy-700 hover:text-navy-900 px-3 py-1.5 rounded-lg border border-navy-200 bg-white">
                                        {{ $locale === 'en' ? 'View' : 'Lihat' }}
                                    </a>
                                @endif
                                @if(! $notif->read_at)
                                    <form action="{{ route('notifications.read', $notif->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                            {{ $locale === 'en' ? 'Mark Read' : 'Dibaca' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-slate-500 text-center py-4">
                    {{ $locale === 'en' ? 'No notifications yet.' : 'Belum ada notifikasi saat ini.' }}
                </p>
            @endif
        </div>
    </section>

    <!-- My Shipments History Table -->
    <section id="riwayat-pengiriman" class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-200 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-navy-900">{{ $locale === 'en' ? 'My Cargo Shipments' : 'Riwayat Pengiriman Saya' }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $locale === 'en' ? 'Filter by shipment number, status, carrier, or ETA condition' : 'Filter berdasarkan nomor resi, status, carrier, atau kondisi ETA' }}</p>
                </div>
            </div>

            <form method="GET" action="{{ url('/dashboard') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Resi / Cargo..." class="rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3.5 py-2 text-sm focus:outline-none focus:border-navy-700">

                <select name="status" class="rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3 py-2 text-sm focus:outline-none focus:border-navy-700">
                    <option value="">Semua Status</option>
                    @foreach(config('cargotrace.statuses', ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED']) as $st)
                        <option value="{{ $st }}" {{ strtoupper(str_replace(' ', '_', (string) request('status'))) === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>

                <select name="carrier_id" class="rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3 py-2 text-sm focus:outline-none focus:border-navy-700">
                    <option value="">Semua Carrier</option>
                    @foreach($carriers ?? [] as $car)
                        <option value="{{ $car->id }}" {{ request('carrier_id') == $car->id ? 'selected' : '' }}>{{ $car->name }}</option>
                    @endforeach
                </select>

                <select name="delayed" class="rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3 py-2 text-sm focus:outline-none focus:border-navy-700">
                    <option value="">Semua ETA</option>
                    <option value="1" {{ request('delayed') === '1' ? 'selected' : '' }}>Delayed Only</option>
                    <option value="0" {{ request('delayed') === '0' ? 'selected' : '' }}>On Time Only</option>
                </select>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-navy-900 hover:bg-navy-800 text-white rounded-xl px-4 py-2 text-sm font-semibold transition">Filter</button>
                    <a href="{{ url('/dashboard#riwayat-pengiriman') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl px-3.5 py-2 text-sm font-semibold">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-navy-900 text-white text-xs uppercase tracking-wider">
                        <th class="px-5 py-3.5 font-semibold">Tracking Number</th>
                        <th class="px-5 py-3.5 font-semibold">{{ $locale === 'en' ? 'Route' : 'Rute (Asal → Tujuan)' }}</th>
                        <th class="px-5 py-3.5 font-semibold">Carrier</th>
                        <th class="px-5 py-3.5 font-semibold">Status</th>
                        <th class="px-5 py-3.5 font-semibold">ETA</th>
                        <th class="px-5 py-3.5 font-semibold text-right">{{ $locale === 'en' ? 'Action' : 'Aksi' }}</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-slate-700 divide-y divide-slate-100">
                    @forelse($myShipments ?? [] as $shipment)
                        @php
                            $st = strtoupper(str_replace(' ', '_', $shipment->status ?? 'CREATED'));
                            $pillClass = match ($st) {
                                'DELIVERED' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                'IN_TRANSIT' => 'bg-navy-50 text-navy-900 border-navy-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-navy-50/40 transition">
                            <td class="px-5 py-4 font-mono text-xs font-bold text-navy-900">
                                <a href="{{ url('/track/' . $shipment->shipment_number) }}" class="hover:underline">
                                    {{ $shipment->shipment_number }}
                                </a>
                            </td>
                            <td class="px-5 py-4 font-medium text-slate-900">
                                {{ $shipment->originLocation->name ?? '-' }}
                                <span class="text-navy-600 mx-1">→</span>
                                {{ $shipment->destinationLocation->name ?? '-' }}
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $shipment->carrier->name ?? '-' }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex px-2.5 py-1 rounded-md text-xs font-mono font-semibold border {{ $pillClass }}">
                                    {{ $st }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-600 space-y-1">
                                <div class="font-mono">{{ $shipment->expected_arrival_date ?? '-' }}</div>
                                @if($shipment->is_delayed)
                                    <span class="inline-flex bg-rose-50 text-rose-700 border border-rose-200 px-2 py-0.5 rounded text-[10px] font-bold">
                                        DELAYED (+{{ $shipment->delay_hours }}h)
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ url('/track/' . $shipment->shipment_number) }}" class="inline-flex items-center gap-1 bg-navy-900 hover:bg-navy-800 text-white px-3.5 py-1.5 rounded-lg text-xs font-semibold transition">
                                    <span>{{ $locale === 'en' ? 'Track & Map' : 'Lacak & Peta' }}</span>
                                    <span>→</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400 text-sm">
                                {{ $locale === 'en' ? 'No shipments found matching your criteria.' : 'Tidak ada riwayat pengiriman yang sesuai filter.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($myShipments, 'links'))
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/60">
                {{ $myShipments->links() }}
            </div>
        @endif
    </section>
@endsection
