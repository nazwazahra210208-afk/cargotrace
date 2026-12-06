<!DOCTYPE html>
<html lang="{{ session('locale', 'id') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ session('locale', 'id') == 'en' ? 'Customer Dashboard - CargoTrace' : 'Dashboard Customer - CargoTrace' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .light-glass {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(191, 219, 254, 0.6);
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 font-sans min-h-screen relative bg-cover bg-center" style="background-image: linear-gradient(to bottom, rgba(241, 245, 249, 0.88), rgba(226, 232, 240, 0.96)), url('https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?q=80&w=1920&auto=format&fit=crop');">

    <!-- Navbar -->
    <nav class="light-glass border-b border-blue-200 sticky top-0 z-50 px-6 py-4 shadow-sm">
        <div class="container mx-auto flex justify-between items-center">
            <div class="flex items-center space-x-3">
                <div class="bg-blue-900 text-white p-2 rounded-xl shadow">🚢</div>
                <h1 class="text-xl font-extrabold tracking-wide text-blue-950">
                    CargoTrace <span class="text-blue-700 font-medium">— {{ session('locale', 'id') == 'en' ? 'Customer Portal' : 'Portal Pelanggan' }}</span>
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

        @if(session('error'))
            <div class="bg-red-50 border border-red-300 text-red-800 px-5 py-4 rounded-2xl text-sm font-semibold shadow-sm">
                {{ session('error') }}
            </div>
        @endif

        <!-- Welcome Banner -->
        <div class="light-glass rounded-2xl p-8 shadow-lg border-l-8 border-blue-900 flex flex-col md:flex-row justify-between items-start md:items-center">
            <div>
                <h2 class="text-3xl font-black text-blue-950 mb-2">
                    {{ session('locale', 'id') == 'en' ? 'Welcome, ' . (auth()->user()->name ?? 'Customer') . '!' : 'Selamat Datang, ' . (auth()->user()->name ?? 'Pelanggan') . '!' }}
                </h2>
                <p class="text-slate-600 text-sm md:text-base font-medium">
                    {{ session('locale', 'id') == 'en' ? 'Track your active cargo shipments and monitor global maritime routes seamlessly.' : 'Pantau pengiriman kargo aktif Anda dan lacak rute pelayaran maritim dengan mudah.' }}
                </p>
            </div>
            <div class="mt-4 md:mt-0 bg-blue-950 text-blue-100 border border-blue-800 px-4 py-2 rounded-xl text-xs font-mono font-bold tracking-wider shadow">
                ACCOUNT TYPE: CUSTOMER
            </div>
        </div>

        <!-- Quick Track Box -->
        <div class="light-glass rounded-2xl p-6 shadow-md border border-blue-200">
            <h3 class="text-lg font-extrabold text-blue-950 mb-4 flex items-center space-x-2">
                <span>🔍</span>
                <span>{{ session('locale', 'id') == 'en' ? 'Quick Shipment Tracking' : 'Lacak Resi Pengiriman Cepat' }}</span>
            </h3>
            <form action="{{ url('/track/search') }}" method="POST" class="flex flex-col md:flex-row gap-4">
                @csrf
                <input type="text" name="shipment_number" placeholder="{{ session('locale', 'id') == 'en' ? 'Enter your tracking number (e.g., CRG-2026-001)' : 'Masukkan nomor resi Anda (contoh: CRG-2026-001)' }}" required class="flex-1 bg-white/95 border border-blue-200 rounded-xl px-4 py-3 text-sm uppercase font-mono focus:outline-none focus:border-blue-700 shadow-inner font-medium">
                <button type="submit" class="bg-blue-950 hover:bg-blue-900 text-white px-8 py-3 rounded-xl text-sm font-bold transition shadow-md">
                    {{ session('locale', 'id') == 'en' ? 'Track Cargo' : 'Lacak Kargo' }}
                </button>
            </form>
        </div>

        <!-- Statistik Ringkasan Pengiriman Customer -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <a href="{{ url('/dashboard#riwayat-pengiriman') }}" class="light-glass p-5 rounded-2xl shadow-md border border-blue-200 hover:border-blue-500 transition">
                <p class="text-xs uppercase font-bold text-blue-900">Total Shipments</p>
                <h3 class="text-3xl font-black text-blue-950 mt-2">{{ $totalShipments ?? 0 }}</h3>
            </a>
            <a href="{{ url('/dashboard?status=IN_TRANSIT#riwayat-pengiriman') }}" class="light-glass p-5 rounded-2xl shadow-md border border-blue-200 hover:border-blue-500 transition">
                <p class="text-xs uppercase font-bold text-blue-900">In Transit</p>
                <h3 class="text-3xl font-black text-blue-700 mt-2">{{ $inTransitCount ?? 0 }}</h3>
            </a>
            <a href="{{ url('/dashboard?status=DELIVERED#riwayat-pengiriman') }}" class="light-glass p-5 rounded-2xl shadow-md border border-emerald-200 hover:border-emerald-500 transition">
                <p class="text-xs uppercase font-bold text-emerald-900">Delivered</p>
                <h3 class="text-3xl font-black text-emerald-700 mt-2">{{ $deliveredCount ?? 0 }}</h3>
            </a>
            <a href="{{ url('/dashboard?delayed=1#riwayat-pengiriman') }}" class="light-glass p-5 rounded-2xl shadow-md border border-rose-200 hover:border-rose-500 transition">
                <p class="text-xs uppercase font-bold text-rose-900">Delayed</p>
                <h3 class="text-3xl font-black text-rose-700 mt-2">{{ $delayedCount ?? 0 }}</h3>
            </a>
            <div class="light-glass p-5 rounded-2xl shadow-md border border-amber-200">
                <p class="text-xs uppercase font-bold text-amber-900">Active Exceptions</p>
                <h3 class="text-3xl font-black text-amber-700 mt-2">{{ $openExceptionsCount ?? 0 }}</h3>
            </div>
        </div>

        <!-- In-App Notifications Panel -->
        <div class="light-glass rounded-2xl p-6 shadow-md border border-blue-200 space-y-4">
            <div class="flex flex-wrap justify-between items-center gap-2">
                <h3 class="text-lg font-extrabold text-blue-950 flex items-center gap-2">
                    <span>🔔</span>
                    <span>{{ session('locale', 'id') == 'en' ? 'Notifications' : 'Notifikasi Pengiriman' }}</span>
                    @if(($unreadNotificationsCount ?? 0) > 0)
                        <span class="bg-rose-600 text-white text-xs font-bold px-2.5 py-0.5 rounded-full">
                            {{ $unreadNotificationsCount }} Unread
                        </span>
                    @endif
                </h3>

                @if(($unreadNotificationsCount ?? 0) > 0)
                    <form action="{{ route('notifications.readAll') }}" method="POST">
                        @csrf
                        <button type="submit" class="text-xs font-bold text-blue-900 hover:underline">
                            {{ session('locale', 'id') == 'en' ? 'Mark all as read' : 'Tandai semua dibaca' }}
                        </button>
                    </form>
                @endif
            </div>

            @if(isset($notifications) && $notifications->count() > 0)
                <div class="space-y-2">
                    @foreach($notifications as $notif)
                        <div class="flex flex-wrap justify-between items-center gap-3 p-3.5 rounded-xl border {{ $notif->read_at ? 'bg-white/60 border-slate-200' : 'bg-blue-50 border-blue-300' }}">
                            <div>
                                <p class="text-sm font-bold text-blue-950">{{ $notif->title }}</p>
                                <p class="text-xs text-slate-600 mt-0.5">{{ $notif->message }}</p>
                                <p class="text-[11px] font-mono text-slate-400 mt-1">{{ $notif->created_at?->diffForHumans() }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                @if($notif->shipment)
                                    <a href="{{ url('/track/' . $notif->shipment->shipment_number) }}" class="text-xs font-bold text-blue-800 hover:underline">View</a>
                                @endif
                                @if(! $notif->read_at)
                                    <form action="{{ route('notifications.read', $notif->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="bg-blue-950 text-white px-2.5 py-1 rounded-lg text-[11px] font-bold">Read</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-slate-500">Belum ada notifikasi baru.</p>
            @endif
        </div>

        <!-- Tabel Daftar Kiriman Milik Customer (Dengan Filter & Pagination) -->
        <div id="riwayat-pengiriman" class="light-glass rounded-2xl p-6 shadow-md border border-blue-200 space-y-4">
            <h3 class="text-lg font-extrabold text-blue-950 flex items-center space-x-2">
                <span>📋</span>
                <span>{{ session('locale', 'id') == 'en' ? 'My Cargo Shipments History' : 'Riwayat Pengiriman Kargo Saya' }}</span>
            </h3>

            <form method="GET" action="{{ url('/dashboard') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Resi / Cargo..." class="rounded-xl border border-blue-200 bg-white px-3.5 py-2 text-sm">
                <select name="status" class="rounded-xl border border-blue-200 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Status</option>
                    @foreach(config('cargotrace.statuses', ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED']) as $st)
                        <option value="{{ $st }}" {{ strtoupper(str_replace(' ', '_', (string) request('status'))) === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
                <select name="carrier_id" class="rounded-xl border border-blue-200 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Carrier</option>
                    @foreach($carriers ?? [] as $car)
                        <option value="{{ $car->id }}" {{ request('carrier_id') == $car->id ? 'selected' : '' }}>{{ $car->name }}</option>
                    @endforeach
                </select>
                <select name="delayed" class="rounded-xl border border-blue-200 bg-white px-3 py-2 text-sm">
                    <option value="">Semua ETA</option>
                    <option value="1" {{ request('delayed') === '1' ? 'selected' : '' }}>Delayed Only</option>
                    <option value="0" {{ request('delayed') === '0' ? 'selected' : '' }}>On Time Only</option>
                </select>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-blue-950 text-white rounded-xl px-4 py-2 text-sm font-bold">Filter</button>
                    <a href="{{ url('/dashboard#riwayat-pengiriman') }}" class="bg-slate-200 text-slate-700 rounded-xl px-3 py-2 text-sm font-bold">Reset</a>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-blue-950 text-blue-100 uppercase text-xs border-b border-blue-900">
                            <th class="p-4 rounded-l-xl">TRACKING NUMBER</th>
                            <th class="p-4">{{ session('locale', 'id') == 'en' ? 'ROUTE (ORIGIN → DESTINATION)' : 'RUTE (ASAL → TUJUAN)' }}</th>
                            <th class="p-4">CARRIER</th>
                            <th class="p-4">STATUS</th>
                            <th class="p-4">ETA / DELAY</th>
                            <th class="p-4 rounded-r-xl text-right">{{ session('locale', 'id') == 'en' ? 'ACTION' : 'AKSI' }}</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm text-slate-700 divide-y divide-blue-100">
                        @forelse($myShipments ?? [] as $shipment)
                            <tr class="hover:bg-blue-50/60 transition">
                                <td class="p-4 font-mono text-xs text-blue-900 font-bold">
                                    <a href="{{ url('/track/' . $shipment->shipment_number) }}" class="underline hover:text-blue-700">
                                        {{ $shipment->shipment_number }}
                                    </a>
                                </td>
                                <td class="p-4 font-semibold text-slate-900">
                                    {{ $shipment->originLocation->name ?? '-' }} → {{ $shipment->destinationLocation->name ?? '-' }}
                                </td>
                                <td class="p-4 text-slate-600 font-medium">{{ $shipment->carrier->name ?? '-' }}</td>
                                <td class="p-4">
                                    <span class="bg-blue-100 text-blue-900 border border-blue-300 px-3 py-1 rounded-md text-xs font-mono font-bold shadow-sm">
                                        {{ $shipment->status ?? 'CREATED' }}
                                    </span>
                                </td>
                                <td class="p-4 text-xs text-slate-500 font-medium space-y-1">
                                    <div>{{ $shipment->expected_arrival_date ?? '-' }}</div>
                                    @if($shipment->is_delayed)
                                        <span class="bg-rose-100 text-rose-900 px-2 py-0.5 rounded text-[10px] font-bold inline-block">
                                            DELAYED (+{{ $shipment->delay_hours }}h)
                                        </span>
                                    @endif
                                </td>
                                <td class="p-4 text-right">
                                    <a href="{{ url('/track/' . $shipment->shipment_number) }}" class="inline-block bg-blue-950 hover:bg-blue-900 text-white px-3.5 py-1.5 rounded-lg text-xs font-bold transition shadow-sm">
                                        {{ session('locale', 'id') == 'en' ? 'Track & Map' : 'Lacak & Peta' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-8 text-center text-slate-400 italic">
                                    {{ session('locale', 'id') == 'en' ? 'No shipment history found under your account.' : 'Belum ada riwayat pengiriman kargo yang terdaftar di akun Anda.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(method_exists($myShipments, 'links'))
                <div>
                    {{ $myShipments->links() }}
                </div>
            @endif
        </div>

    </div>
</body>
</html>
