@extends('layouts.app')

@section('title', session('locale', 'id') == 'en' ? 'Add Carrier - CargoTrace Admin' : 'Tambah Carrier - CargoTrace Admin')
@section('portal_label', 'Administrator Portal')

@section('content')
    @php $locale = session('locale', 'id'); @endphp

    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="border-b border-slate-100 pb-4 flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-navy-900">
                        {{ $locale === 'en' ? 'New Carrier Form' : 'Formulir Tambah Carrier Baru' }}
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">{{ $locale === 'en' ? 'Register a shipping line or fleet partner.' : 'Daftarkan perusahaan pelayaran atau mitra logistik baru.' }}</p>
                </div>
                <a href="{{ route('admin.carriers.index') }}" class="text-xs font-semibold text-navy-700 hover:text-navy-900">
                    ← {{ $locale === 'en' ? 'Back' : 'Kembali' }}
                </a>
            </div>

            <form action="{{ route('admin.carriers.store') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                        {{ $locale === 'en' ? 'Carrier Name / Shipping Line' : 'Nama Carrier / Perusahaan Pelayaran' }}
                    </label>
                    <input type="text" name="name" value="{{ old('name') }}" placeholder="{{ $locale === 'en' ? 'e.g., Pacific Global Line' : 'Contoh: Samudera Indonesia Line' }}" required
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                        {{ $locale === 'en' ? 'Carrier Code' : 'Kode Carrier' }}
                    </label>
                    <input type="text" name="code" value="{{ old('code') }}" placeholder="{{ $locale === 'en' ? 'e.g., PGL-01' : 'Contoh: SML-01' }}" required
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm font-mono uppercase focus:outline-none focus:border-navy-700">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">
                        {{ $locale === 'en' ? 'Contact Number (Optional)' : 'Nomor Kontak (Opsional)' }}
                    </label>
                    <input type="text" name="contact_number" value="{{ old('contact_number') }}" placeholder="Contoh: +62 21 555888"
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-4 py-3 text-sm focus:outline-none focus:border-navy-700">
                </div>

                <div class="pt-4 flex justify-end gap-3 border-t border-slate-100">
                    <a href="{{ route('admin.carriers.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-5 py-2.5 rounded-xl text-sm font-semibold transition">
                        {{ $locale === 'en' ? 'Cancel' : 'Batal' }}
                    </a>
                    <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white px-6 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition">
                        {{ $locale === 'en' ? 'Save Carrier' : 'Simpan Carrier' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
