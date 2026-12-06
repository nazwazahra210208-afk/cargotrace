@extends('layouts.app')

@section('title', ($title ?? 'Kelola User') . ' - CargoTrace Admin')
@section('portal_label', 'Administrator Portal')

@section('content')
    @php $locale = session('locale', 'id'); @endphp

    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-4 border-l-4 border-l-navy-900">
        <div>
            <h1 class="text-2xl font-extrabold text-navy-900 tracking-tight">{{ $title ?? 'Daftar Pengguna Sistem' }}</h1>
            <p class="text-sm text-slate-600 mt-1">
                {{ $locale === 'en' ? 'Manage Administrator, Logistics Operator, and Customer accounts.' : 'Kelola akun Administrator, Operator Logistik, dan Customer.' }}
            </p>
        </div>

        <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-2 bg-navy-900 hover:bg-navy-800 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition shrink-0">
            <span>+</span>
            <span>{{ $locale === 'en' ? 'Add New User' : 'Tambah User Baru' }}</span>
        </a>
    </section>

    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-navy-900 text-white text-xs uppercase tracking-wider">
                        <th class="px-5 py-3.5 font-semibold">ID</th>
                        <th class="px-5 py-3.5 font-semibold">{{ $locale === 'en' ? 'Name' : 'Nama' }}</th>
                        <th class="px-5 py-3.5 font-semibold">Email</th>
                        <th class="px-5 py-3.5 font-semibold">{{ $locale === 'en' ? 'Role' : 'Hak Akses' }}</th>
                        <th class="px-5 py-3.5 font-semibold text-center">{{ $locale === 'en' ? 'Actions' : 'Aksi' }}</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-slate-700 divide-y divide-slate-100">
                    @forelse($users ?? [] as $user)
                        <tr class="hover:bg-navy-50/40 transition">
                            <td class="px-5 py-4 font-mono text-xs text-navy-900 font-bold">#{{ $user->id }}</td>
                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $user->name }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $user->email }}</td>
                            <td class="px-5 py-4">
                                <span class="px-2.5 py-1 rounded-md text-xs font-mono font-semibold uppercase {{ $user->role === 'admin' ? 'bg-navy-900 text-white' : 'bg-navy-50 text-navy-900 border border-navy-100' }}">
                                    {{ $user->role }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if(auth()->id() == $user->id)
                                    <span class="text-xs text-slate-400 italic">({{ $locale === 'en' ? 'Your Account' : 'Akun Anda' }})</span>
                                @else
                                    <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('{{ $locale === 'en' ? 'Are you sure you want to delete this user?' : 'Yakin ingin menghapus user ini?' }}');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                            {{ $locale === 'en' ? 'Delete' : 'Hapus' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400 text-sm">
                                {{ $locale === 'en' ? 'No user data found.' : 'Belum ada data pengguna.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
