@extends('layouts.app')

@section('title', $isEdit ? 'Edit Operasi ' . $operasi->kode : 'Buka Operasi Bencana Baru')
@section('page_title', $isEdit ? 'Edit Operasi · ' . $operasi->kode : 'Buka Operasi Tanggap Darurat Baru')
@section('page_subtitle', 'Setiap operasi menyimpan daftar posko terdampak, perhitungan prioritas ARAS, dan riwayat armada secara terpisah')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="mb-4">
        <a href="{{ route('operasi.index') }}" class="text-xs font-semibold text-zinc-600 hover:text-zinc-950">← Kembali ke Daftar Operasi</a>
    </div>

    <div class="surface p-6">
        <form action="{{ $isEdit ? route('operasi.update', $operasi) : route('operasi.store') }}" method="POST" class="space-y-5">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="kode" class="mb-1 block text-xs font-semibold text-zinc-700">Kode Operasi *</label>
                    <input type="text" id="kode" name="kode" required maxlength="32"
                           value="{{ old('kode', $operasi->kode) }}"
                           placeholder="OPS-2026-02"
                           class="w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-sm font-bold uppercase focus:border-zinc-900 focus:outline-none">
                </div>
                <div>
                    <label for="jenis_bencana" class="mb-1 block text-xs font-semibold text-zinc-700">Jenis Bencana *</label>
                    <input type="text" id="jenis_bencana" name="jenis_bencana" required maxlength="60"
                           value="{{ old('jenis_bencana', $operasi->jenis_bencana) }}"
                           class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-semibold text-zinc-700">Status Operasi *</label>
                    <select id="status" name="status" required class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
                        @foreach ($statusOptions as $stKey => $stLabel)
                            <option value="{{ $stKey }}" @selected(old('status', $operasi->status) === $stKey)>{{ $stLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="nama" class="mb-1 block text-xs font-semibold text-zinc-700">Nama Operasi Tanggap Darurat *</label>
                <input type="text" id="nama" name="nama" required maxlength="180"
                       value="{{ old('nama', $operasi->nama) }}"
                       placeholder="Contoh: Tanggap Darurat Banjir Rob Jakarta Utara — Februari 2026"
                       class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
            </div>

            <div>
                <label for="wilayah" class="mb-1 block text-xs font-semibold text-zinc-700">Cakupan Wilayah *</label>
                <input type="text" id="wilayah" name="wilayah" required maxlength="150"
                       value="{{ old('wilayah', $operasi->wilayah) }}"
                       placeholder="Contoh: Kota Administrasi Jakarta Utara"
                       class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="tanggal_mulai" class="mb-1 block text-xs font-semibold text-zinc-700">Tanggal Mulai *</label>
                    <input type="date" id="tanggal_mulai" name="tanggal_mulai" required
                           value="{{ old('tanggal_mulai', $operasi->tanggal_mulai?->toDateString()) }}"
                           class="w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-sm focus:border-zinc-900 focus:outline-none">
                </div>
                <div>
                    <label for="tanggal_selesai" class="mb-1 block text-xs font-semibold text-zinc-700">Tanggal Selesai (Opsional)</label>
                    <input type="date" id="tanggal_selesai" name="tanggal_selesai"
                           value="{{ old('tanggal_selesai', $operasi->tanggal_selesai?->toDateString()) }}"
                           class="w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-sm focus:border-zinc-900 focus:outline-none">
                </div>
            </div>

            <div>
                <label for="keterangan" class="mb-1 block text-xs font-semibold text-zinc-700">Keterangan / Dasar Penetapan Status</label>
                <textarea id="keterangan" name="keterangan" rows="3" maxlength="1500"
                          class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none">{{ old('keterangan', $operasi->keterangan) }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-zinc-100 pt-4">
                <a href="{{ route('operasi.index') }}" class="rounded-lg border border-zinc-200 px-4 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50">Batal</a>
                <button type="submit" class="rounded-lg bg-[#c2410c] px-5 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Buka Operasi & Lanjut Input Posko →' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
