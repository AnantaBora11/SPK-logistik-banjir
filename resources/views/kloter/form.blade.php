@extends('layouts.app')

@section('title', $isEdit ? 'Edit Kloter Distribusi' : 'Tambah Kloter Distribusi')
@section('page_title', $isEdit ? 'Edit Kloter · ' . $kloter->kode : 'Tambah Klasifikasi Kloter Baru')
@section('page_subtitle', 'Tentukan batas persentase utilitas ARAS (Ki %) dan instruksi aksi lapangan BPBD')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="mb-4">
        <a href="{{ route('kloter.index') }}" class="text-xs font-semibold text-zinc-600 hover:text-zinc-950">← Kembali ke Kloter &amp; Operasional</a>
    </div>

    <div class="surface p-6">
        <form action="{{ $isEdit ? route('kloter.update', $kloter) : route('kloter.store') }}" method="POST" class="space-y-5">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="urutan" class="mb-1 block text-xs font-semibold text-zinc-700">Urutan *</label>
                    <input type="number" id="urutan" name="urutan" required min="1" max="20"
                           value="{{ old('urutan', $kloter->urutan) }}"
                           class="w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-sm tabular-nums focus:border-zinc-900 focus:outline-none">
                </div>
                <div>
                    <label for="kode" class="mb-1 block text-xs font-semibold text-zinc-700">Kode Kloter *</label>
                    <input type="text" id="kode" name="kode" required maxlength="30"
                           value="{{ old('kode', $kloter->kode) }}"
                           class="w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-sm font-bold uppercase focus:border-zinc-900 focus:outline-none">
                </div>
                <div>
                    <label for="warna" class="mb-1 block text-xs font-semibold text-zinc-700">Warna *</label>
                    <select id="warna" name="warna" required
                            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
                        @foreach ($warnaOptions as $wKey => $wLabel)
                            <option value="{{ $wKey }}" @selected(old('warna', $kloter->warna) === $wKey)>{{ $wLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="nama" class="mb-1 block text-xs font-semibold text-zinc-700">Nama Klasifikasi Prioritas *</label>
                <input type="text" id="nama" name="nama" required maxlength="150"
                       value="{{ old('nama', $kloter->nama) }}"
                       class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="batas_bawah" class="mb-1 block text-xs font-semibold text-zinc-700">Batas Bawah Ki (%) — Inklusif (≥) *</label>
                    <input type="number" id="batas_bawah" name="batas_bawah" step="0.01" min="0" max="100" required
                           value="{{ old('batas_bawah', $kloter->batas_bawah) }}"
                           class="w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-sm tabular-nums focus:border-zinc-900 focus:outline-none">
                </div>
                <div>
                    <label for="batas_atas" class="mb-1 block text-xs font-semibold text-zinc-700">Batas Atas Ki (%) — Eksklusif (&lt;)</label>
                    <input type="number" id="batas_atas" name="batas_atas" step="0.01" min="0" max="100"
                           value="{{ old('batas_atas', $kloter->batas_atas) }}"
                           placeholder="100 atau kosongkan untuk tertinggi"
                           class="w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-sm tabular-nums focus:border-zinc-900 focus:outline-none">
                </div>
            </div>

            <div>
                <label for="rekomendasi_aksi" class="mb-1 block text-xs font-semibold text-zinc-700">Rekomendasi Aksi Operasional BPBD *</label>
                <input type="text" id="rekomendasi_aksi" name="rekomendasi_aksi" required maxlength="500"
                       value="{{ old('rekomendasi_aksi', $kloter->rekomendasi_aksi) }}"
                       class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
            </div>

            <div>
                <label for="deskripsi" class="mb-1 block text-xs font-semibold text-zinc-700">Keterangan Tambahan</label>
                <textarea id="deskripsi" name="deskripsi" rows="2" maxlength="1000"
                          class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">{{ old('deskripsi', $kloter->deskripsi) }}</textarea>
            </div>

            <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-xs font-medium text-zinc-700">
                <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $kloter->is_active)) class="h-4 w-4 rounded border-zinc-300">
                <span>Aktifkan kloter ini pada hasil perangkingan ARAS</span>
            </label>

            <div class="flex items-center justify-end gap-2 border-t border-zinc-100 pt-4">
                <a href="{{ route('kloter.index') }}" class="rounded-lg border border-zinc-200 px-4 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50">Batal</a>
                <button type="submit" class="rounded-lg bg-zinc-900 px-5 py-2 text-xs font-semibold text-white hover:bg-zinc-800">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kloter' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
