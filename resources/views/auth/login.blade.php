<!DOCTYPE html>
<html lang="{{ session('locale', 'id') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CargoTrace</title>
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
    <div class="h-1.5 bg-navy-900 w-full"></div>

    <div class="w-full max-w-md mx-auto p-6">
        <div class="bg-white rounded-2xl p-8 shadow-sm border border-slate-200 relative space-y-6">
            <div class="flex justify-between items-center">
                <a href="{{ url('/track') }}" class="text-xs font-semibold text-navy-700 hover:underline">
                    ← {{ session('locale', 'id') == 'en' ? 'Track Resi' : 'Lacak Resi' }}
                </a>
                <div class="flex items-center bg-slate-100 rounded-lg p-0.5 text-xs font-semibold">
                    <a href="{{ route('admin.lang', 'id') }}" class="px-2.5 py-1 rounded-md {{ session('locale', 'id') == 'id' ? 'bg-navy-900 text-white' : 'text-slate-500' }}">ID</a>
                    <a href="{{ route('admin.lang', 'en') }}" class="px-2.5 py-1 rounded-md {{ session('locale', 'id') == 'en' ? 'bg-navy-900 text-white' : 'text-slate-500' }}">EN</a>
                </div>
            </div>

            <div class="text-center space-y-2">
                <div class="mx-auto w-12 h-12 bg-navy-900 text-white rounded-xl flex items-center justify-center text-xl shadow-sm">🚢</div>
                <h1 class="text-2xl font-extrabold text-navy-900 tracking-tight">CargoTrace</h1>
                <p class="text-slate-500 text-sm">
                    {{ session('locale', 'id') == 'en' ? 'Sign in to access your logistics portal' : 'Masuk untuk mengakses portal pengiriman Anda' }}
                </p>
            </div>

            @if ($errors->any())
                <div class="bg-rose-50 border border-rose-200 text-rose-800 p-3.5 rounded-xl text-xs font-medium space-y-1">
                    @foreach ($errors->all() as $error)
                        <p>• {{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form action="{{ url('/login') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="admin@cargotrace.com" required
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        {{ session('locale', 'id') == 'en' ? 'Password' : 'Kata Sandi' }}
                    </label>
                    <input type="password" name="password" placeholder="••••••••" required
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                </div>

                <button type="submit" class="w-full bg-navy-900 hover:bg-navy-800 text-white py-3 rounded-xl text-sm font-semibold transition shadow-sm">
                    {{ session('locale', 'id') == 'en' ? 'Sign In' : 'Masuk' }}
                </button>
            </form>
        </div>
    </div>

    <div class="text-center py-4 text-xs text-slate-400">
        CargoTrace — Global Shipment Visibility &amp; Tracking Platform
    </div>
</body>
</html>
