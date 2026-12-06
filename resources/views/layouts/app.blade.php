<!DOCTYPE html>
<html lang="{{ session('locale', 'id') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CargoTrace')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: {
                            50: '#f0f4fa',
                            100: '#dce5f2',
                            200: '#bfd0e8',
                            600: '#254a91',
                            700: '#1c3a75',
                            800: '#142b59',
                            900: '#0b1d42',
                            950: '#071430',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet" />
    @stack('head')
</head>
<body class="bg-slate-50 text-slate-800 font-sans antialiased min-h-screen flex flex-col">

    @php
        $locale = session('locale', 'id');
        $user = auth()->user();
        $role = $user?->role;
        $homeUrl = match ($role) {
            'admin' => route('admin.dashboard'),
            'operator', 'customer' => url('/dashboard'),
            default => url('/track'),
        };
    @endphp

    <!-- Top Navigation Bar (Navy & White) -->
    <header class="bg-navy-900 text-white border-b border-navy-800 sticky top-0 z-50 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-4">
                <!-- Brand + Primary Navigation -->
                <div class="flex items-center gap-8">
                    <a href="{{ $homeUrl }}" class="flex items-center gap-3 group shrink-0">
                        <div class="w-9 h-9 rounded-xl bg-white text-navy-900 flex items-center justify-center shadow-sm font-black text-lg">
                            🚢
                        </div>
                        <div class="leading-tight">
                            <span class="text-lg font-extrabold tracking-tight text-white">CargoTrace</span>
                            <span class="hidden sm:block text-[11px] font-medium text-navy-200 tracking-wide">
                                @yield('portal_label', $role ? ucfirst($role).' Portal' : 'Tracking Platform')
                            </span>
                        </div>
                    </a>

                    @auth
                        <nav class="hidden md:flex items-center gap-1 text-sm font-medium">
                            @if($role === 'admin')
                                <a href="{{ route('admin.dashboard') }}" class="px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.dashboard') ? 'bg-white text-navy-900 font-semibold shadow-sm' : 'text-navy-100 hover:bg-navy-800 hover:text-white' }}">
                                    Dashboard
                                </a>
                                <a href="{{ route('admin.shipments.index') }}" class="px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.shipments.*') ? 'bg-white text-navy-900 font-semibold shadow-sm' : 'text-navy-100 hover:bg-navy-800 hover:text-white' }}">
                                    {{ $locale === 'en' ? 'Shipments' : 'Pengiriman' }}
                                </a>
                                <a href="{{ route('admin.carriers.index') }}" class="px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.carriers.*') ? 'bg-white text-navy-900 font-semibold shadow-sm' : 'text-navy-100 hover:bg-navy-800 hover:text-white' }}">
                                    Carriers
                                </a>
                                <a href="{{ route('admin.locations.index') }}" class="px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.locations.*') ? 'bg-white text-navy-900 font-semibold shadow-sm' : 'text-navy-100 hover:bg-navy-800 hover:text-white' }}">
                                    {{ $locale === 'en' ? 'Locations' : 'Lokasi' }}
                                </a>
                                <a href="{{ route('admin.users.index') }}" class="px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.users.*') ? 'bg-white text-navy-900 font-semibold shadow-sm' : 'text-navy-100 hover:bg-navy-800 hover:text-white' }}">
                                    {{ $locale === 'en' ? 'Users' : 'Pengguna' }}
                                </a>
                            @elseif($role === 'operator')
                                <a href="{{ url('/dashboard') }}" class="px-3.5 py-2 rounded-lg transition {{ request()->is('dashboard') ? 'bg-white text-navy-900 font-semibold shadow-sm' : 'text-navy-100 hover:bg-navy-800 hover:text-white' }}">
                                    Dashboard
                                </a>
                                <a href="{{ url('/shipments') }}" class="px-3.5 py-2 rounded-lg transition {{ request()->is('shipments') ? 'bg-white text-navy-900 font-semibold shadow-sm' : 'text-navy-100 hover:bg-navy-800 hover:text-white' }}">
                                    {{ $locale === 'en' ? 'Shipments' : 'Pengiriman' }}
                                </a>
                                <a href="{{ url('/shipments/create') }}" class="px-3.5 py-2 rounded-lg transition {{ request()->is('shipments/create') ? 'bg-white text-navy-900 font-semibold shadow-sm' : 'text-navy-100 hover:bg-navy-800 hover:text-white' }}">
                                    {{ $locale === 'en' ? '+ New Shipment' : '+ Tambah Shipment' }}
                                </a>
                            @elseif($role === 'customer')
                                <a href="{{ url('/dashboard') }}" class="px-3.5 py-2 rounded-lg transition {{ request()->is('dashboard') ? 'bg-white text-navy-900 font-semibold shadow-sm' : 'text-navy-100 hover:bg-navy-800 hover:text-white' }}">
                                    Dashboard
                                </a>
                                <a href="{{ url('/dashboard#riwayat-pengiriman') }}" class="px-3.5 py-2 rounded-lg transition text-navy-100 hover:bg-navy-800 hover:text-white">
                                    {{ $locale === 'en' ? 'My Shipments' : 'Pengiriman Saya' }}
                                </a>
                            @endif
                        </nav>
                    @endauth
                </div>

                <!-- Right Utility Controls -->
                <div class="flex items-center gap-3">
                    <!-- Language Switcher -->
                    <div class="flex items-center bg-navy-800/80 border border-navy-700 rounded-lg p-0.5 text-xs font-semibold">
                        <a href="{{ route('admin.lang', 'id') }}" class="px-2.5 py-1 rounded-md transition {{ $locale === 'id' ? 'bg-white text-navy-900 shadow-sm' : 'text-navy-200 hover:text-white' }}">ID</a>
                        <a href="{{ route('admin.lang', 'en') }}" class="px-2.5 py-1 rounded-md transition {{ $locale === 'en' ? 'bg-white text-navy-900 shadow-sm' : 'text-navy-200 hover:text-white' }}">EN</a>
                    </div>

                    @auth
                        <div class="hidden sm:flex items-center gap-2 bg-navy-800/60 border border-navy-700/80 px-3 py-1.5 rounded-lg">
                            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                            <span class="text-xs font-semibold text-white truncate max-w-[140px]">{{ $user->name }}</span>
                            <span class="text-[10px] font-mono uppercase px-1.5 py-0.5 rounded bg-navy-950 text-navy-200">{{ $role }}</span>
                        </div>

                        <form action="/logout" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="bg-white/10 hover:bg-white hover:text-navy-900 text-white border border-white/20 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition">
                                {{ $locale === 'en' ? 'Logout' : 'Keluar' }}
                            </button>
                        </form>
                    @else
                        <a href="{{ url('/login') }}" class="bg-white text-navy-900 hover:bg-navy-50 px-4 py-1.5 rounded-lg text-xs font-bold transition shadow-sm">
                            {{ $locale === 'en' ? 'Login' : 'Masuk' }}
                        </a>
                    @endauth
                </div>
            </div>

            <!-- Mobile Navigation Strip -->
            @auth
                <div class="flex md:hidden items-center gap-1 pb-3 overflow-x-auto text-xs font-medium">
                    @if($role === 'admin')
                        <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->routeIs('admin.dashboard') ? 'bg-white text-navy-900 font-semibold' : 'bg-navy-800 text-navy-100' }}">Dashboard</a>
                        <a href="{{ route('admin.shipments.index') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->routeIs('admin.shipments.*') ? 'bg-white text-navy-900 font-semibold' : 'bg-navy-800 text-navy-100' }}">Shipments</a>
                        <a href="{{ route('admin.carriers.index') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->routeIs('admin.carriers.*') ? 'bg-white text-navy-900 font-semibold' : 'bg-navy-800 text-navy-100' }}">Carriers</a>
                        <a href="{{ route('admin.locations.index') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->routeIs('admin.locations.*') ? 'bg-white text-navy-900 font-semibold' : 'bg-navy-800 text-navy-100' }}">Locations</a>
                        <a href="{{ route('admin.users.index') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->routeIs('admin.users.*') ? 'bg-white text-navy-900 font-semibold' : 'bg-navy-800 text-navy-100' }}">Users</a>
                    @elseif($role === 'operator')
                        <a href="{{ url('/dashboard') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->is('dashboard') ? 'bg-white text-navy-900 font-semibold' : 'bg-navy-800 text-navy-100' }}">Dashboard</a>
                        <a href="{{ url('/shipments') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->is('shipments') ? 'bg-white text-navy-900 font-semibold' : 'bg-navy-800 text-navy-100' }}">Shipments</a>
                        <a href="{{ url('/shipments/create') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->is('shipments/create') ? 'bg-white text-navy-900 font-semibold' : 'bg-navy-800 text-navy-100' }}">+ New</a>
                    @elseif($role === 'customer')
                        <a href="{{ url('/dashboard') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->is('dashboard') ? 'bg-white text-navy-900 font-semibold' : 'bg-navy-800 text-navy-100' }}">Dashboard</a>
                    @endif
                </div>
            @endauth
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3.5 rounded-xl text-sm font-medium flex items-center gap-2.5 shadow-sm">
                <span class="text-emerald-600 font-bold">✓</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3.5 rounded-xl text-sm font-medium flex items-center gap-2.5 shadow-sm">
                <span class="text-rose-600 font-bold">!</span>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3.5 rounded-xl text-sm space-y-1 shadow-sm">
                @foreach($errors->all() as $error)
                    <p class="font-medium">• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-200 bg-white mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row justify-between items-center gap-2 text-xs text-slate-500">
            <span><strong class="text-navy-900">CargoTrace</strong> — Global Shipment Visibility &amp; Tracking Platform</span>
            <span>Clean White &amp; Navy UI</span>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
