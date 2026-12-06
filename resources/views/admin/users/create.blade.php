@extends('layouts.app')

@section('title', session('locale', 'id') == 'en' ? 'Add User - CargoTrace Admin' : 'Tambah User - CargoTrace Admin')
@section('portal_label', 'Administrator Portal')

@section('content')
    @php $locale = session('locale', 'id'); @endphp

    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="border-b border-slate-100 pb-4 flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-navy-900">
                        {{ $locale === 'en' ? 'New User Form' : 'Formulir Tambah User Baru' }}
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Create an administrator, operator, or customer account.' : 'Buat akun baru untuk Administrator, Operator, atau Customer.' }}</p>
                </div>
                <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-navy-700 hover:text-navy-900">
                    ← {{ $locale === 'en' ? 'Back' : 'Kembali' }}
                </a>
            </div>

            <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                        {{ $locale === 'en' ? 'Full Name' : 'Nama Lengkap' }}
                    </label>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="{{ $locale === 'en' ? 'e.g., John Doe' : 'Contoh: Budi Santoso' }}" required
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="user@cargotrace.com" required
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Password</label>
                    <input type="password" name="password" placeholder="••••••••" required
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                        {{ $locale === 'en' ? 'Role / Permission' : 'Hak Akses (Role)' }}
                    </label>
                    <select name="role" required class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm font-medium text-slate-800 focus:outline-none focus:border-navy-700">
                        <option value="admin">Administrator</option>
                        <option value="operator">{{ $locale === 'en' ? 'Logistics Operator' : 'Operator Logistik' }}</option>
                        <option value="customer">Customer</option>
                    </select>
                </div>

                <div class="pt-4 flex justify-end gap-3 border-t border-slate-100">
                    <a href="{{ route('admin.users.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-5 py-2.5 rounded-xl text-sm font-semibold transition">
                        {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                    </a>
                    <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white px-6 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition">
                        {{ $locale === 'en' ? 'Save User' : 'Simpan User' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
