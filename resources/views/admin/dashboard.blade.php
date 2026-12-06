@extends('layouts.app')

@section('title', session('locale', 'id') == 'en' ? 'Admin Dashboard - CargoTrace' : 'Dashboard Admin - CargoTrace')
@section('portal_label', 'Administrator Portal')

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endpush

@section('content')
    @php $locale = session('locale', 'id'); @endphp

    <!-- Clean White & Navy Welcome Header -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6 border-l-4 border-l-navy-900">
        <div class="space-y-1.5">
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-navy-700 bg-navy-50 px-3 py-1 rounded-full border border-navy-100">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                System Active &amp; Monitored
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-900 tracking-tight">
                {{ $locale === 'en' ? 'Administrator Overview' : 'Ringkasan Sistem Administrator' }}
            </h1>
            <p class="text-sm text-slate-600 max-w-2xl">
                {{ $locale === 'en'
                    ? 'Manage users, carriers, port locations, global shipments, and inspect real-time operational audit logs.'
                    : 'Kelola pengguna, armada carrier, lokasi pelabuhan, pengiriman global, dan pantau jejak audit sistem secara terpusat.' }}
            </p>
        </div>

        <div class="flex flex-wrap gap-3 shrink-0">
            <a href="{{ route('admin.shipments.create') }}" class="inline-flex items-center gap-2 bg-navy-900 hover:bg-navy-800 text-white px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition">
                <span>+</span>
                <span>{{ $locale === 'en' ? 'New Shipment' : 'Tambah Shipment' }}</span>
            </a>
            <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-2 bg-white hover:bg-navy-50 text-navy-900 border border-navy-200 px-4 py-2.5 rounded-xl text-sm font-semibold transition">
                <span>{{ $locale === 'en' ? '+ Add User' : '+ Tambah User' }}</span>
            </a>
        </div>
    </section>

    <!-- User & Master Data Summary Strip -->
    <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        <a href="{{ route('admin.users.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-navy-600 hover:shadow transition group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ $locale === 'en' ? 'Total Users' : 'Total User' }}</span>
                <span class="w-8 h-8 rounded-lg bg-navy-50 text-navy-900 flex items-center justify-center text-sm group-hover:bg-navy-900 group-hover:text-white transition">👥</span>
            </div>
            <p class="text-3xl font-extrabold text-navy-900 mt-3">{{ $totalUsers ?? 0 }}</p>
        </a>

        <a href="{{ route('admin.users.index', ['role' => 'operator']) }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-navy-600 hover:shadow transition group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Operators</span>
                <span class="w-8 h-8 rounded-lg bg-navy-50 text-navy-900 flex items-center justify-center text-sm group-hover:bg-navy-900 group-hover:text-white transition">🛠️</span>
            </div>
            <p class="text-3xl font-extrabold text-navy-900 mt-3">{{ $totalOperators ?? 0 }}</p>
        </a>

        <a href="{{ route('admin.users.index', ['role' => 'customer']) }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-navy-600 hover:shadow transition group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Customers</span>
                <span class="w-8 h-8 rounded-lg bg-navy-50 text-navy-900 flex items-center justify-center text-sm group-hover:bg-navy-900 group-hover:text-white transition">👤</span>
            </div>
            <p class="text-3xl font-extrabold text-navy-900 mt-3">{{ $totalCustomers ?? 0 }}</p>
        </a>

        <a href="{{ route('admin.carriers.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-navy-600 hover:shadow transition group">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Carriers</span>
                <span class="w-8 h-8 rounded-lg bg-navy-50 text-navy-900 flex items-center justify-center text-sm group-hover:bg-navy-900 group-hover:text-white transition">🚢</span>
            </div>
            <p class="text-3xl font-extrabold text-navy-900 mt-3">{{ $totalCarriers ?? 0 }}</p>
        </a>

        <a href="{{ route('admin.locations.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-navy-600 hover:shadow transition group col-span-2 sm:col-span-1">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ $locale === 'en' ? 'Locations' : 'Lokasi Hub' }}</span>
                <span class="w-8 h-8 rounded-lg bg-navy-50 text-navy-900 flex items-center justify-center text-sm group-hover:bg-navy-900 group-hover:text-white transition">📍</span>
            </div>
            <p class="text-3xl font-extrabold text-navy-900 mt-3">{{ $totalLocations ?? 0 }}</p>
        </a>
    </section>

    <!-- Operational Shipment KPIs -->
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <a href="{{ route('admin.shipments.index') }}" class="bg-navy-900 text-white rounded-2xl p-5 shadow-sm hover:bg-navy-800 transition">
            <p class="text-xs font-semibold uppercase tracking-wider text-navy-200">Total Shipments</p>
            <h3 class="text-3xl font-extrabold mt-2">{{ $totalShipments ?? 0 }}</h3>
            <p class="text-xs text-navy-200 mt-1">{{ $locale === 'en' ? 'View all shipments →' : 'Lihat semua pengiriman →' }}</p>
        </a>

        <a href="{{ route('admin.shipments.index', ['status' => 'IN_TRANSIT']) }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-navy-600 transition">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">In Transit</p>
            <h3 class="text-3xl font-extrabold text-navy-700 mt-2">{{ $inTransitCount ?? 0 }}</h3>
            <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Currently en route' : 'Sedang dalam perjalanan' }}</p>
        </a>

        <a href="{{ route('admin.shipments.index', ['status' => 'DELIVERED']) }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-emerald-500 transition">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Delivered</p>
            <h3 class="text-3xl font-extrabold text-emerald-700 mt-2">{{ $deliveredCount ?? 0 }}</h3>
            <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Completed deliveries' : 'Pengiriman selesai' }}</p>
        </a>

        <a href="{{ route('admin.shipments.index', ['delayed' => '1']) }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-rose-400 transition">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Delayed</p>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200">{{ $delayRate ?? 0 }}%</span>
            </div>
            <h3 class="text-3xl font-extrabold text-rose-700 mt-2">{{ $delayedCount ?? 0 }}</h3>
            <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Past expected arrival' : 'Melewati jadwal ETA' }}</p>
        </a>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Open Exceptions</p>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200">{{ $exceptionRate ?? 0 }}%</span>
            </div>
            <h3 class="text-3xl font-extrabold text-amber-700 mt-2">{{ $openExceptionsCount ?? 0 }}</h3>
            <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Requires attention' : 'Memerlukan tindak lanjut' }}</p>
        </div>
    </section>

    <!-- Charts -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-navy-900">{{ $locale === 'en' ? 'Shipments by Lifecycle Status' : 'Distribusi Status Pengiriman' }}</h3>
                    <p class="text-xs text-slate-500">{{ $locale === 'en' ? 'Live breakdown across 5 lifecycle stages' : 'Data aktual 5 tahap siklus pengiriman' }}</p>
                </div>
            </div>
            <div class="h-64">
                <canvas id="adminStatusChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-navy-900">{{ $locale === 'en' ? 'Shipments by Carrier' : 'Distribusi Shipment per Carrier' }}</h3>
                    <p class="text-xs text-slate-500">{{ $locale === 'en' ? 'Volume share across active shipping lines' : 'Proporsi pengiriman tiap mitra carrier' }}</p>
                </div>
            </div>
            <div class="h-64">
                <canvas id="adminCarrierChart"></canvas>
            </div>
        </div>
    </section>

    <!-- System Audit Log Table -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-200 flex flex-wrap justify-between items-center gap-4">
            <div>
                <h3 class="text-base font-bold text-navy-900">{{ $locale === 'en' ? 'System Audit Logs' : 'Jejak Audit Sistem (Audit Logs)' }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">{{ $locale === 'en' ? 'Chronological record of operational and administrative actions' : 'Catatan kronologis perubahan entitas sistem' }}</p>
            </div>

            <form method="GET" action="{{ route('admin.dashboard') }}" class="flex items-center gap-2 text-xs">
                <select name="audit_entity" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-700 focus:outline-none focus:border-navy-700">
                    <option value="">All Entities</option>
                    <option value="Shipment" {{ request('audit_entity') === 'Shipment' ? 'selected' : '' }}>Shipment</option>
                    <option value="TrackingEvent" {{ request('audit_entity') === 'TrackingEvent' ? 'selected' : '' }}>TrackingEvent</option>
                    <option value="ShipmentException" {{ request('audit_entity') === 'ShipmentException' ? 'selected' : '' }}>ShipmentException</option>
                    <option value="Carrier" {{ request('audit_entity') === 'Carrier' ? 'selected' : '' }}>Carrier</option>
                    <option value="Location" {{ request('audit_entity') === 'Location' ? 'selected' : '' }}>Location</option>
                    <option value="User" {{ request('audit_entity') === 'User' ? 'selected' : '' }}>User</option>
                </select>
                <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white px-3.5 py-2 rounded-lg font-semibold transition">Filter</button>
                @if(request()->filled('audit_entity'))
                    <a href="{{ route('admin.dashboard') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-2 rounded-lg font-semibold">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-navy-900 text-white text-xs uppercase tracking-wider">
                        <th class="px-5 py-3.5 font-semibold">ID</th>
                        <th class="px-5 py-3.5 font-semibold">{{ $locale === 'en' ? 'Actor' : 'Aktor' }}</th>
                        <th class="px-5 py-3.5 font-semibold">{{ $locale === 'en' ? 'Action' : 'Aksi' }}</th>
                        <th class="px-5 py-3.5 font-semibold">{{ $locale === 'en' ? 'Entity' : 'Entitas' }}</th>
                        <th class="px-5 py-3.5 font-semibold">{{ $locale === 'en' ? 'Details' : 'Keterangan' }}</th>
                        <th class="px-5 py-3.5 font-semibold">{{ $locale === 'en' ? 'Timestamp' : 'Waktu' }}</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-slate-700 divide-y divide-slate-100">
                    @forelse($auditLogs ?? [] as $log)
                        <tr class="hover:bg-navy-50/40 transition">
                            <td class="px-5 py-3.5 font-mono text-xs text-navy-900 font-bold">#{{ $log->id }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $log->user->name ?? 'System' }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex px-2.5 py-1 rounded-md text-xs font-mono font-semibold bg-navy-50 text-navy-900 border border-navy-100">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-700">{{ $log->target_entity ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $log->details ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-500 font-mono whitespace-nowrap">{{ $log->created_at }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400 text-sm">
                                {{ $locale === 'en' ? 'No audit logs recorded yet.' : 'Belum ada catatan audit log.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($auditLogs, 'links'))
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/60">
                {{ $auditLogs->links() }}
            </div>
        @endif
    </section>
@endsection

@push('scripts')
<script>
    const adminStatusCtx = document.getElementById('adminStatusChart').getContext('2d');
    new Chart(adminStatusCtx, {
        type: 'bar',
        data: {
            labels: ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'],
            datasets: [{
                label: 'Shipments',
                data: {{ \Illuminate\Support\Js::from($statusCounts ?? [0, 0, 0, 0, 0]) }},
                backgroundColor: ['#94a3b8', '#4b74b8', '#254a91', '#0b1d42', '#059669'],
                borderRadius: 8,
                maxBarThickness: 44
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: 'rgba(148, 163, 184, 0.15)' } },
                x: { grid: { display: false } }
            }
        }
    });

    const adminCarrierData = {{ \Illuminate\Support\Js::from($carrierBreakdown ?? []) }};
    const adminCarrierCtx = document.getElementById('adminCarrierChart').getContext('2d');
    new Chart(adminCarrierCtx, {
        type: 'doughnut',
        data: {
            labels: adminCarrierData.map(item => item.name),
            datasets: [{
                data: adminCarrierData.map(item => item.total),
                backgroundColor: ['#0b1d42', '#1c3a75', '#254a91', '#4b74b8', '#64748b', '#0284c7', '#059669', '#94a3b8'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 14 } } }
        }
    });
</script>
@endpush
