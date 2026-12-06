<!DOCTYPE html>
<html lang="{{ session('locale', 'id') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CargoTrace — Global Shipment Visibility</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: { 50: '#f0f4fa', 100: '#dce5f2', 700: '#1c3a75', 800: '#142b59', 900: '#0b1d42' }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-50 text-slate-800 font-sans min-h-screen flex flex-col justify-between">
    <header class="bg-navy-900 text-white border-b border-navy-800">
        <div class="max-w-5xl mx-auto px-6 py-4 flex justify-between items-center">
            <div class="flex items-center gap-2.5">
                <span class="bg-white text-navy-900 w-8 h-8 rounded-lg flex items-center justify-center text-base">🚢</span>
                <span class="font-extrabold tracking-tight text-lg">CargoTrace</span>
            </div>

            <div class="flex items-center gap-3">
                <div class="flex items-center bg-navy-800 rounded-lg p-0.5 text-xs font-semibold">
                    <a href="{{ route('admin.lang', 'id') }}" class="px-2.5 py-1 rounded-md {{ session('locale', 'id') == 'id' ? 'bg-white text-navy-900' : 'text-navy-200' }}">ID</a>
                    <a href="{{ route('admin.lang', 'en') }}" class="px-2.5 py-1 rounded-md {{ session('locale', 'id') == 'en' ? 'bg-white text-navy-900' : 'text-navy-200' }}">EN</a>
                </div>

                @auth
                    @php
                        $dashUrl = auth()->user()->role === 'admin' ? route('admin.dashboard') : url('/dashboard');
                    @endphp
                    <a href="{{ $dashUrl }}" class="bg-white text-navy-900 hover:bg-navy-50 px-4 py-2 rounded-lg text-xs font-bold transition">
                        Dashboard
                    </a>
                @else
                    <a href="{{ url('/login') }}" class="bg-white text-navy-900 hover:bg-navy-50 px-4 py-2 rounded-lg text-xs font-bold transition">
                        {{ session('locale', 'id') == 'en' ? 'System Login' : 'Masuk Sistem' }}
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="max-w-xl w-full mx-auto px-4 py-12">
        <div class="bg-white rounded-2xl p-8 sm:p-10 shadow-sm border border-slate-200 text-center space-y-6">
            <div class="mx-auto w-14 h-14 bg-navy-900 text-white rounded-2xl flex items-center justify-center text-2xl shadow-sm">
                🚢
            </div>

            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-navy-900">CargoTrace</h1>
                <p class="text-slate-500 text-sm mt-2">
                    {{ session('locale', 'id') == 'en' ? 'Global Maritime Logistics Tracking & Transparency Platform' : 'Platform Pelacakan & Transparansi Logistik Maritim Global' }}
                </p>
            </div>

            @if(session('error'))
                <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-xs font-semibold">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-xs font-semibold">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ url('/track/search') }}" method="POST" class="space-y-3">
                @csrf
                <input
                    type="text"
                    name="shipment_number"
                    value="{{ old('shipment_number') }}"
                    required
                    placeholder="{{ session('locale', 'id') == 'en' ? 'ENTER TRACKING NUMBER (E.G. CRG-2026-001)' : 'MASUKKAN NOMOR RESI (CONTOH: CRG-2026-001)' }}"
                    class="w-full text-center font-mono font-bold text-sm uppercase tracking-wider rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-5 py-4 text-navy-900 focus:outline-none focus:border-navy-700 transition"
                >

                <button type="submit" class="w-full bg-navy-900 hover:bg-navy-800 text-white font-bold tracking-wide uppercase text-xs py-3.5 rounded-xl shadow-sm transition">
                    {{ session('locale', 'id') == 'en' ? 'Track Shipment' : 'Lacak Pengiriman' }}
                </button>
            </form>

            <div class="pt-1">
                @auth
                    <a href="{{ $dashUrl }}" class="text-xs font-semibold text-navy-700 hover:underline">
                        {{ session('locale', 'id') == 'en' ? 'Go to System Dashboard' : 'Masuk ke Dashboard Sistem' }}
                    </a>
                @else
                    <a href="{{ url('/login') }}" class="text-xs font-semibold text-navy-700 hover:underline">
                        {{ session('locale', 'id') == 'en' ? 'Go to System Dashboard' : 'Masuk ke Dashboard Sistem' }}
                    </a>
                @endauth
            </div>
        </div>
    </main>

    <footer class="text-center py-4 text-xs text-slate-400">
        CargoTrace — White &amp; Navy Logistics UI
    </footer>
</body>
</html>
