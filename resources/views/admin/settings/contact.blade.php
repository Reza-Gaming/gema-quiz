@extends('layouts.app', ['title' => 'Kontak Bantuan'])

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#17664e]">Pengaturan situs</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-[#143e32] sm:text-[28px]">Link Hubungi admin</h1>
        <p class="mt-1.5 text-xs text-slate-500">
            Satu tautan untuk semua bantuan admin: dipakai di halaman login dan card bantuan di sidebar guru/siswa.
            Card tidak ditampilkan untuk admin.
        </p>
    </div>

    <div class="card rounded-2xl border border-slate-100 p-5 shadow-sm sm:p-7">
        <form action="{{ route('admin.settings.contact.update') }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="contact_url" class="mb-2 block text-xs font-bold text-slate-700">Alamat tautan</label>
                <input
                    id="contact_url"
                    name="contact_url"
                    type="text"
                    inputmode="url"
                    autocomplete="off"
                    value="{{ old('contact_url', $contactUrl) }}"
                    placeholder="https://wa.me/6281234567890"
                    class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-[#17664e] focus:ring-2 focus:ring-[#17664e]/10"
                    required
                >
                @error('contact_url')
                    <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
                <p class="mt-2 text-xs leading-relaxed text-slate-500">
                    Gunakan tautan HTTP/HTTPS (misalnya WhatsApp), alamat email dengan awalan <code>mailto:</code>, atau nomor telepon dengan awalan <code>tel:</code>.
                </p>

                <div class="mt-3 rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <p class="text-[10px] font-bold uppercase tracking-[0.08em] text-[#17664e]">Tautan ini tampil di</p>
                    <ul class="mt-2 space-y-1.5 text-xs leading-relaxed text-slate-600">
                        <li>Halaman login: <span class="font-bold text-[#17664e]">Hubungi admin sekolah</span></li>
                        <li>Card bantuan sidebar guru &amp; siswa: <span class="font-bold text-[#17664e]">Hubungi admin</span></li>
                    </ul>
                    <a href="{{ $contactUrl }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex text-xs font-bold text-[#17664e] hover:underline">
                        Uji tautan tersimpan
                    </a>
                </div>
            </div>

            @foreach ([
                'guru' => ['label' => 'Guru', 'visible' => $supportContactGuruVisible],
                'siswa' => ['label' => 'Siswa', 'visible' => $supportContactSiswaVisible],
            ] as $role => $setting)
            @php($field = "support_contact_{$role}_visible")
            <div class="flex items-start justify-between gap-4 rounded-xl border border-slate-100 bg-slate-50 p-4">
                <div>
                    <label for="{{ $field }}" class="text-xs font-bold text-slate-700">Card Hubungi admin — {{ $setting['label'] }}</label>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500">Tampilkan card bantuan di sidebar role {{ strtolower($setting['label']) }}.</p>
                    @error($field)
                        <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                    <input type="hidden" name="{{ $field }}" value="0">
                    <input
                        id="{{ $field }}"
                        name="{{ $field }}"
                        type="checkbox"
                        value="1"
                        class="peer sr-only"
                        {{ old($field, $setting['visible']) ? 'checked' : '' }}
                    >
                    <span class="h-6 w-11 rounded-full bg-slate-300 transition peer-checked:bg-[#17664e] peer-focus-visible:ring-4 peer-focus-visible:ring-emerald-700/20"></span>
                    <span class="absolute left-0.5 h-5 w-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                    <span class="sr-only">Tampilkan card Hubungi admin untuk {{ strtolower($setting['label']) }}</span>
                </label>
            </div>
            @endforeach

            <div class="flex justify-end border-t border-slate-100 pt-4">
                <button type="submit" class="btn btn-primary !rounded-xl !px-5 !py-2.5 !text-xs shadow-sm">
                    Simpan pengaturan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
