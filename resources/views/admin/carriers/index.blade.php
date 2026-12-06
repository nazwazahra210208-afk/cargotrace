@extends('layouts.app')

@section('title', session('locale', 'id') == 'en' ? 'Carrier Management - CargoTrace Admin' : 'Kelola Carrier - CargoTrace Admin')
@section('portal_label', 'Administrator Portal')

@section('content')
    @php $locale = session('locale', 'id'); @endphp

    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-4 border-l-4 border-l-navy-900">
        <div>
            <h1 class="text-2xl font-extrabold text-navy-900 tracking-tight">
                {{ $locale === 'en' ? 'Carriers / Fleet List' : 'Daftar Carrier / Armada' }}
            </h1>
            <p class="text-sm text-slate-600 mt-1">
                {{ $locale === 'en' ? 'Manage shipping lines or logistics partner fleets.' : 'Kelola daftar perusahaan pelayaran atau mitra logistik.' }}
            </p>
        </div>

        <a href="{{ route('admin.carriers.create') }}" class="inline-flex items-center gap-2 bg-navy-900 hover:bg-navy-800 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition shrink-0">
            <span>+</span>
            <span>{{ $locale === 'en' ? 'Add Carrier' : 'Tambah Carrier' }}</span>
        </a>
    </section>

    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-navy-900 text-white text-xs uppercase tracking-wider">
                        <th class="px-5 py-3.5 font-semibold">ID</th>
                        <th class="px-5 py-3.5 font-semibold">{{ $locale === 'en' ? 'Carrier Name' : 'Nama Carrier' }}</th>
                        <th class="px-5 py-3.5 font-semibold">{{ $locale === 'en' ? 'Code' : 'Kode' }}</th>
                        <th class="px-5 py-3.5 font-semibold">{{ $locale === 'en' ? 'Contact' : 'Kontak' }}</th>
                        <th class="px-5 py-3.5 font-semibold text-center">{{ $locale === 'en' ? 'Actions' : 'Aksi' }}</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-slate-700 divide-y divide-slate-100">
                    @forelse($carriers ?? [] as $carrier)
                        <tr class="hover:bg-navy-50/40 transition">
                            <td class="px-5 py-4 font-mono text-xs text-navy-900 font-bold">#{{ $carrier->id }}</td>
                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $carrier->name }}</td>
                            <td class="px-5 py-4">
                                <span class="font-mono text-xs font-semibold px-2.5 py-1 rounded-md bg-navy-50 text-navy-900 border border-navy-100">{{ $carrier->code }}</span>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $carrier->contact_number ?? '-' }}</td>
                            <td class="px-5 py-4 text-center">
                                <form action="{{ route('admin.carriers.destroy', $carrier->id) }}" method="POST" onsubmit="return confirm('{{ $locale === 'en' ? 'Are you sure you want to delete this carrier?' : 'Yakin ingin menghapus carrier ini?' }}');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                        {{ $locale === 'en' ? 'Delete' : 'Hapus' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400 text-sm">
                                {{ $locale === 'en' ? 'No carriers registered yet.' : 'Belum ada data carrier yang terdaftar.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
