@extends('layouts.app')

@section('title', session('locale', 'id') == 'en' ? 'Operator Dashboard - CargoTrace' : 'Dashboard Operator - CargoTrace')
@section('portal_label', 'Logistics Operator Portal')

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endpush

@section('content')
    @php $locale = session('locale', 'id'); @endphp

    <!-- Header -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6 border-l-4 border-l-navy-900">
        <div class="space-y-1.5">
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-navy-700 bg-navy-50 px-3 py-1 rounded-full border border-navy-100">
                Logistics Operations
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-900 tracking-tight">
                {{ $locale === 'en' ? 'Welcome, ' . (auth()->user()->name ?? 'Operator') : 'Selamat Datang, ' . (auth()->user()->name ?? 'Operator') }}
            </h1>
            <p class="text-sm text-slate-600 max-w-2xl">
                {{ $locale === 'en'
                    ? 'Monitor active maritime shipments, enforce status transitions, record tracking checkpoints, and resolve operational exceptions.'
                    : 'Pantau pengiriman kargo aktif, kelola transisi status, catat tracking event, dan tangani kendala operasional.' }}
            </p>
        </div>

        <div class="flex flex-wrap gap-3 shrink-0">
            <a href="{{ url('/shipments') }}" class="inline-flex items-center gap-2 bg-white hover:bg-navy-50 text-navy-900 border border-navy-200 px-4 py-2.5 rounded-xl text-sm font-semibold transition">
                {{ $locale === 'en' ? 'Manage All Shipments' : 'Kelola Pengiriman' }}
            </a>
            <a href="{{ url('/shipments/create') }}" class="inline-flex items-center gap-2 bg-navy-900 hover:bg-navy-800 text-white px-4 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition">
                <span>+</span>
                <span>{{ $locale === 'en' ? 'Create Shipment' : 'Tambah Pengiriman' }}</span>
            </a>
        </div>
    </section>

    <!-- Operational KPIs -->
    <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <a href="{{ url('/shipments') }}" class="bg-navy-900 text-white rounded-2xl p-5 shadow-sm hover:bg-navy-800 transition">
            <p class="text-xs font-semibold uppercase tracking-wider text-navy-200">Total Shipments</p>
            <h3 class="text-3xl font-extrabold mt-2">{{ $totalShipments ?? 0 }}</h3>
            <p class="text-xs text-navy-200 mt-1">{{ $locale === 'en' ? 'Open shipment list →' : 'Buka daftar pengiriman →' }}</p>
        </a>

        <a href="{{ url('/shipments?status=IN_TRANSIT') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-navy-600 transition">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">In Transit</p>
            <h3 class="text-3xl font-extrabold text-navy-700 mt-2">{{ $inTransitCount ?? 0 }}</h3>
            <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Active transit' : 'Dalam perjalanan' }}</p>
        </a>

        <a href="{{ url('/shipments?status=DELIVERED') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-emerald-500 transition">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Delivered</p>
            <h3 class="text-3xl font-extrabold text-emerald-700 mt-2">{{ $deliveredCount ?? 0 }}</h3>
            <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Completed' : 'Sudah tiba' }}</p>
        </a>

        <a href="{{ url('/shipments?delayed=1') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:border-rose-400 transition">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Delayed</p>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200">{{ $delayRate ?? 0 }}%</span>
            </div>
            <h3 class="text-3xl font-extrabold text-rose-700 mt-2">{{ $delayedCount ?? 0 }}</h3>
            <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Needs follow-up' : 'Melewati ETA' }}</p>
        </a>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Open Exceptions</p>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200">{{ $exceptionRate ?? 0 }}%</span>
            </div>
            <h3 class="text-3xl font-extrabold text-amber-700 mt-2">{{ $openExceptionsCount ?? 0 }}</h3>
            <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Open / Investigating' : 'Kendala aktif' }}</p>
        </div>
    </section>

    <!-- Charts -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <h3 class="text-base font-bold text-navy-900 mb-1">
                {{ $locale === 'en' ? 'Shipments by Lifecycle Status' : 'Distribusi Shipment per Status' }}
            </h3>
            <p class="text-xs text-slate-500 mb-4">{{ $locale === 'en' ? 'Current operational pipeline distribution' : 'Distribusi status operasional saat ini' }}</p>
            <div class="h-64">
                <canvas id="operatorStatusChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
            <h3 class="text-base font-bold text-navy-900 mb-1">
                {{ $locale === 'en' ? 'Shipments by Carrier' : 'Distribusi Shipment per Carrier' }}
            </h3>
            <p class="text-xs text-slate-500 mb-4">{{ $locale === 'en' ? 'Active workload by shipping line' : 'Beban pengiriman per armada carrier' }}</p>
            <div class="h-64">
                <canvas id="operatorCarrierChart"></canvas>
            </div>
        </div>
    </section>

    <!-- Priority Active Exceptions -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-navy-900 flex items-center gap-2">
                    <span>⚠️</span>
                    <span>{{ $locale === 'en' ? 'Priority Active Exceptions' : 'Prioritas Kendala Aktif (Open / Investigating)' }}</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">{{ $locale === 'en' ? 'Shipments requiring immediate operator action' : 'Pengiriman yang membutuhkan tindak lanjut segera' }}</p>
            </div>
            <a href="{{ url('/shipments') }}" class="text-xs font-semibold text-navy-700 hover:text-navy-900 hover:underline">
                {{ $locale === 'en' ? 'All Shipments →' : 'Semua Pengiriman →' }}
            </a>
        </div>

        <div class="p-6">
            @if(isset($recentExceptions) && $recentExceptions->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($recentExceptions as $exc)
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 flex justify-between items-start gap-4 hover:border-navy-200 transition">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-mono font-bold text-navy-900 bg-white px-2 py-0.5 rounded border border-slate-200">
                                        {{ $exc->shipment->shipment_number ?? '-' }}
                                    </span>
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full {{ $exc->status === 'INVESTIGATING' ? 'bg-navy-100 text-navy-900' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $exc->status }}
                                    </span>
                                </div>
                                <p class="font-bold text-slate-900 text-sm">{{ $exc->exception_type }} <span class="text-xs font-semibold text-amber-700">({{ $exc->severity }})</span></p>
                                <p class="text-xs text-slate-600">{{ $exc->description }}</p>
                            </div>
                            @if($exc->shipment)
                                <a href="{{ url('/track/' . $exc->shipment->shipment_number) }}" class="bg-navy-900 hover:bg-navy-800 text-white px-3.5 py-2 rounded-lg text-xs font-semibold shrink-0 transition">
                                    {{ $locale === 'en' ? 'Handle' : 'Tangani' }}
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-xl bg-emerald-50/70 border border-emerald-200 p-5 text-sm text-emerald-800 font-medium text-center">
                    {{ $locale === 'en' ? 'No active exceptions at the moment. All monitored shipments are clear.' : 'Tidak ada kendala aktif saat ini.' }}
                </div>
            @endif
        </div>
    </section>
@endsection

@push('scripts')
<script>
    const statusCtx = document.getElementById('operatorStatusChart').getContext('2d');
    new Chart(statusCtx, {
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

    const carrierData = {{ \Illuminate\Support\Js::from($carrierBreakdown ?? []) }};
    const carrierCtx = document.getElementById('operatorCarrierChart').getContext('2d');
    new Chart(carrierCtx, {
        type: 'doughnut',
        data: {
            labels: carrierData.map(item => item.name),
            datasets: [{
                data: carrierData.map(item => item.total),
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
