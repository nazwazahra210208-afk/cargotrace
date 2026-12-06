<!DOCTYPE html>
<html lang="{{ session('locale', 'id') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ session('locale', 'id') == 'en' ? 'Operator Dashboard - CargoTrace' : 'Dashboard Operator - CargoTrace' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .light-glass {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(191, 219, 254, 0.6);
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 font-sans min-h-screen relative bg-cover bg-center" style="background-image: linear-gradient(to bottom, rgba(241, 245, 249, 0.88), rgba(226, 232, 240, 0.96)), url('https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?q=80&w=1920&auto=format&fit=crop');">

    <!-- Navbar Operator -->
    <nav class="light-glass border-b border-blue-200 sticky top-0 z-50 px-6 py-4 shadow-sm">
        <div class="container mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-3">
                <div class="bg-blue-900 text-white p-2 rounded-xl shadow">🚢</div>
                <h1 class="text-xl font-extrabold tracking-wide text-blue-950">
                    CargoTrace <span class="text-blue-700 font-medium">— {{ session('locale', 'id') == 'en' ? 'Operator Portal' : 'Portal Operator' }}</span>
                </h1>
            </div>

            <div class="flex items-center space-x-4">
                <div class="flex space-x-2 text-sm bg-white/90 px-3.5 py-1.5 rounded-full border border-blue-200 shadow-inner font-semibold">
                    <a href="{{ route('admin.lang', 'id') }}" class="{{ session('locale', 'id') == 'id' ? 'text-blue-900 underline' : 'text-slate-400' }}">ID</a>
                    <span class="text-blue-200">|</span>
                    <a href="{{ route('admin.lang', 'en') }}" class="{{ session('locale', 'id') == 'en' ? 'text-blue-900 underline' : 'text-slate-400' }}">EN</a>
                </div>

                <form action="/logout" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="bg-blue-950 hover:bg-blue-900 text-white px-5 py-2 rounded-full text-sm font-semibold transition shadow-md">
                        {{ session('locale', 'id') == 'en' ? 'Logout' : 'Keluar' }}
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container mx-auto p-6 space-y-8 relative z-10">

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-300 text-emerald-900 px-5 py-4 rounded-2xl text-sm font-semibold shadow-sm">
                {{ session('success') }}
            </div>
        @endif

        <!-- Welcome Banner -->
        <div class="light-glass rounded-2xl p-8 shadow-lg border-l-8 border-blue-900 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h2 class="text-3xl font-black text-blue-950 mb-2">
                    {{ session('locale', 'id') == 'en' ? 'Welcome, Operator ' . (auth()->user()->name ?? '') . '!' : 'Selamat Datang, Operator ' . (auth()->user()->name ?? '') . '!' }}
                </h2>
                <p class="text-slate-600 text-sm md:text-base font-medium">
                    {{ session('locale', 'id') == 'en' ? 'Manage cargo shipments, track logistics routes, and handle operational exceptions.' : 'Kelola pengiriman kargo, pantau rute logistik, dan tangani kendala operasional.' }}
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ url('/shipments') }}" class="bg-blue-950 hover:bg-blue-900 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-md transition">
                    {{ session('locale', 'id') == 'en' ? 'Manage Shipments' : 'Kelola Pengiriman' }}
                </a>
                <a href="{{ url('/shipments/create') }}" class="bg-blue-800 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-md transition">
                    {{ session('locale', 'id') == 'en' ? '+ Create Shipment' : '+ Tambah Pengiriman' }}
                </a>
            </div>
        </div>

        <!-- KPI Statistik Operasional (Dari Database) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <a href="{{ url('/shipments') }}" class="light-glass p-5 rounded-2xl shadow-md border border-blue-200 hover:border-blue-500 transition">
                <p class="text-xs uppercase tracking-wider text-blue-900 font-bold">Total Shipments</p>
                <h3 class="text-3xl font-black text-blue-950 mt-2">{{ $totalShipments ?? 0 }}</h3>
                <p class="text-[11px] text-slate-500 mt-1">All active &amp; archived</p>
            </a>

            <a href="{{ url('/shipments?status=IN_TRANSIT') }}" class="light-glass p-5 rounded-2xl shadow-md border border-blue-200 hover:border-blue-500 transition">
                <p class="text-xs uppercase tracking-wider text-blue-900 font-bold">In Transit</p>
                <h3 class="text-3xl font-black text-blue-700 mt-2">{{ $inTransitCount ?? 0 }}</h3>
                <p class="text-[11px] text-slate-500 mt-1">Currently moving</p>
            </a>

            <a href="{{ url('/shipments?status=DELIVERED') }}" class="light-glass p-5 rounded-2xl shadow-md border border-emerald-200 hover:border-emerald-500 transition">
                <p class="text-xs uppercase tracking-wider text-emerald-900 font-bold">Delivered</p>
                <h3 class="text-3xl font-black text-emerald-700 mt-2">{{ $deliveredCount ?? 0 }}</h3>
                <p class="text-[11px] text-slate-500 mt-1">Completed deliveries</p>
            </a>

            <a href="{{ url('/shipments?delayed=1') }}" class="light-glass p-5 rounded-2xl shadow-md border border-rose-200 hover:border-rose-500 transition">
                <p class="text-xs uppercase tracking-wider text-rose-900 font-bold">Delayed</p>
                <h3 class="text-3xl font-black text-rose-700 mt-2">{{ $delayedCount ?? 0 }}</h3>
                <p class="text-[11px] text-rose-600 font-semibold mt-1">Delay Rate: {{ $delayRate ?? 0 }}%</p>
            </a>

            <div class="light-glass p-5 rounded-2xl shadow-md border border-amber-200">
                <p class="text-xs uppercase tracking-wider text-amber-900 font-bold">Open Exceptions</p>
                <h3 class="text-3xl font-black text-amber-700 mt-2">{{ $openExceptionsCount ?? 0 }}</h3>
                <p class="text-[11px] text-amber-700 font-semibold mt-1">Exception Rate: {{ $exceptionRate ?? 0 }}%</p>
            </div>
        </div>

        <!-- Grafik Operasional (Chart.js) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="light-glass rounded-2xl p-6 shadow-md border border-blue-200">
                <h3 class="text-lg font-extrabold text-blue-950 mb-4">
                    {{ session('locale', 'id') == 'en' ? 'Shipments by Lifecycle Status' : 'Distribusi Shipment per Status' }}
                </h3>
                <div class="h-64">
                    <canvas id="operatorStatusChart"></canvas>
                </div>
            </div>

            <div class="light-glass rounded-2xl p-6 shadow-md border border-blue-200">
                <h3 class="text-lg font-extrabold text-blue-950 mb-4">
                    {{ session('locale', 'id') == 'en' ? 'Shipments by Carrier' : 'Distribusi Shipment per Carrier' }}
                </h3>
                <div class="h-64">
                    <canvas id="operatorCarrierChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Prioritas Exception Aktif -->
        <div class="light-glass rounded-2xl p-6 shadow-md border border-amber-200">
            <h3 class="text-lg font-extrabold text-amber-950 mb-4 flex items-center space-x-2">
                <span>⚠️</span>
                <span>{{ session('locale', 'id') == 'en' ? 'Priority Active Exceptions' : 'Prioritas Kendala Aktif (Open / Investigating)' }}</span>
            </h3>
            @if(isset($recentExceptions) && $recentExceptions->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($recentExceptions as $exc)
                        <div class="bg-amber-50/90 border border-amber-200 rounded-xl p-4 flex justify-between items-start gap-3">
                            <div>
                                <p class="text-xs font-mono font-bold text-blue-900">{{ $exc->shipment->shipment_number ?? '-' }}</p>
                                <p class="font-extrabold text-amber-950 text-sm">{{ $exc->exception_type }} ({{ $exc->severity }})</p>
                                <p class="text-xs text-slate-600 mt-1">{{ $exc->description }}</p>
                            </div>
                            @if($exc->shipment)
                                <a href="{{ url('/track/' . $exc->shipment->shipment_number) }}" class="bg-blue-950 text-white px-3 py-1.5 rounded-lg text-xs font-bold shrink-0">
                                    Handle
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-emerald-800 font-medium">Tidak ada exception aktif saat ini.</p>
            @endif
        </div>

    </div>

    <script>
        const statusCtx = document.getElementById('operatorStatusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'bar',
            data: {
                labels: ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'],
                datasets: [{
                    label: 'Shipments',
                    data: {{ \Illuminate\Support\Js::from($statusCounts ?? [0, 0, 0, 0, 0]) }},
                    backgroundColor: ['#94a3b8', '#f59e0b', '#06b6d4', '#2563eb', '#10b981'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });

        const carrierData = @json($carrierBreakdown ?? []);
        const carrierCtx = document.getElementById('operatorCarrierChart').getContext('2d');
        new Chart(carrierCtx, {
            type: 'doughnut',
            data: {
                labels: carrierData.map(item => item.name),
                datasets: [{
                    data: carrierData.map(item => item.total),
                    backgroundColor: ['#1e3a8a', '#0284c7', '#059669', '#d97706', '#dc2626', '#7c3aed', '#0d9488', '#475569']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    </script>
</body>
</html>
