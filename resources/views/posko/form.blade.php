@extends('layouts.app')

@section('title', $isEdit ? 'Edit Posko ' . $alternatif->kode : 'Catat Kaji Cepat Posko')
@section('page_title', $isEdit ? 'Perbarui Laporan Posko · ' . $alternatif->kode . ' (' . $alternatif->nama . ')' : 'Catat Laporan Kaji Cepat Posko / Kelurahan')
@section('page_subtitle', 'Isian kriteria menyesuaikan otomatis dengan ' . $kriterias->count() . ' kriteria aktif & pratinjau skala 1–5 real-time')

@section('content')
@php
    $formulaCfg = [
        'stokPerPosko' => (float) ($settings['stok_awal_per_posko'] ?? 75),
        'berasPerJiwa' => (float) ($settings['konsumsi_beras_per_jiwa'] ?? 0.4),
        'kecepatanTruk' => (float) ($settings['kecepatan_truk_banjir'] ?? 28),
        'tmaMaks' => (float) ($settings['batas_tma_maks_cm'] ?? 150),
        'bobotRw' => (float) ($settings['bobot_rw_kerusakan'] ?? 0.4),
        'bobotTma' => (float) ($settings['bobot_tma_kerusakan'] ?? 0.6),
    ];
    $backOperasiId = $alternatif->operasi_bencana_id ?? $operasi?->id;
@endphp

<div class="mx-auto max-w-5xl">
    <div class="mb-4">
        <a href="{{ route('posko.index', $backOperasiId ? ['operasi_id' => $backOperasiId] : []) }}" class="text-xs font-semibold text-zinc-600 hover:text-zinc-950">← Kembali ke Daftar Posko</a>
    </div>

    <form id="posko-dynamic-form"
          data-scale-rules='@json($scaleRulesJson)'
          data-formula-cfg='@json($formulaCfg)'
          action="{{ $isEdit ? route('posko.update', $alternatif) : route('posko.store') }}"
          method="POST">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Left Column: Identity & Field Context --}}
            <div class="surface space-y-4 p-5 lg:col-span-6">
                <div class="border-b border-zinc-100 pb-2.5">
                    <h2 class="text-sm font-bold text-zinc-950">1. Identitas Wilayah &amp; Data Kaji Cepat TRC</h2>
                    <p class="text-[11px] text-zinc-500">Data dasar pengungsian yang juga bisa dipakai untuk menghitung otomatis C2, C3, dan C4.</p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label for="operasi_bencana_id" class="mb-1 block text-xs font-semibold text-zinc-700">Operasi Bencana *</label>
                        <select id="operasi_bencana_id" name="operasi_bencana_id" required class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-xs font-semibold focus:border-zinc-900 focus:outline-none">
                            @foreach ($operasis as $op)
                                <option value="{{ $op->id }}" @selected((int) old('operasi_bencana_id', $backOperasiId) === $op->id)>
                                    {{ $op->kode }} · {{ $op->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="kode" class="mb-1 block text-xs font-semibold text-zinc-700">Kode Lokasi *</label>
                        <input type="text" id="kode" name="kode" required maxlength="24"
                               value="{{ old('kode', $alternatif->kode) }}"
                               placeholder="A35"
                               class="w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-xs font-bold uppercase focus:border-zinc-900 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="nama" class="mb-1 block text-xs font-semibold text-zinc-700">Nama Kelurahan / Posko Pengungsian *</label>
                    <input type="text" id="nama" name="nama" required maxlength="150"
                           value="{{ old('nama', $alternatif->nama) }}"
                           placeholder="Contoh: Kel. Bukit Duri / Posko SDN 01"
                           class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-xs focus:border-zinc-900 focus:outline-none">
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="kecamatan" class="mb-1 block text-xs font-semibold text-zinc-700">Kecamatan</label>
                        <input type="text" id="kecamatan" name="kecamatan" maxlength="100"
                               value="{{ old('kecamatan', $alternatif->kecamatan) }}"
                               placeholder="Contoh: Tebet"
                               class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-xs focus:border-zinc-900 focus:outline-none">
                    </div>
                    <div>
                        <label for="kota_kabupaten" class="mb-1 block text-xs font-semibold text-zinc-700">Kota / Kabupaten</label>
                        <input type="text" id="kota_kabupaten" name="kota_kabupaten" maxlength="100"
                               value="{{ old('kota_kabupaten', $alternatif->kota_kabupaten) }}"
                               placeholder="Contoh: Jakarta Selatan"
                               class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-xs focus:border-zinc-900 focus:outline-none">
                    </div>
                </div>

                {{-- Operational Field Data (feeds auto-calculator) --}}
                <div class="rounded-lg border border-zinc-200 bg-zinc-50/70 p-3.5">
                    <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                        <span class="font-mono text-[10px] font-bold text-zinc-600 uppercase">Data Kaji Cepat (Bantu Hitung C2/C3/C4)</span>
                        <button type="button" id="btn-calc-bnpb"
                                class="rounded-md bg-zinc-900 px-2.5 py-1 text-[10px] font-semibold text-white hover:bg-zinc-800">
                            Hitung C2, C3, C4 Otomatis →
                        </button>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                        <div>
                            <label for="jumlah_pengungsi" class="mb-1 block text-[11px] font-medium text-zinc-600">Total Pengungsi (jiwa)</label>
                            <input type="number" id="jumlah_pengungsi" name="jumlah_pengungsi" min="0"
                                   value="{{ old('jumlah_pengungsi', $alternatif->jumlah_pengungsi) }}"
                                   class="w-full rounded-md border border-zinc-300 bg-white px-2.5 py-1.5 font-mono text-xs tabular-nums">
                        </div>
                        <div>
                            <label for="jumlah_posko" class="mb-1 block text-[11px] font-medium text-zinc-600">Jumlah Posko</label>
                            <input type="number" id="jumlah_posko" name="jumlah_posko" min="1"
                                   value="{{ old('jumlah_posko', $alternatif->jumlah_posko) }}"
                                   class="w-full rounded-md border border-zinc-300 bg-white px-2.5 py-1.5 font-mono text-xs tabular-nums">
                        </div>
                        <div>
                            <label for="stok_beras_kg" class="mb-1 block text-[11px] font-medium text-zinc-600">Stok Beras (kg)</label>
                            <input type="number" step="0.5" id="stok_beras_kg" name="stok_beras_kg" min="0"
                                   value="{{ old('stok_beras_kg', $alternatif->stok_beras_kg) }}"
                                   placeholder="Otomatis"
                                   class="w-full rounded-md border border-zinc-300 bg-white px-2.5 py-1.5 font-mono text-xs tabular-nums">
                        </div>
                        <div>
                            <label for="tma_maks_cm" class="mb-1 block text-[11px] font-medium text-zinc-600">TMA Maks (cm)</label>
                            <input type="number" id="tma_maks_cm" name="tma_maks_cm" min="0"
                                   value="{{ old('tma_maks_cm', $alternatif->tma_maks_cm) }}"
                                   class="w-full rounded-md border border-zinc-300 bg-white px-2.5 py-1.5 font-mono text-xs tabular-nums">
                        </div>
                        <div>
                            <label for="rw_terdampak" class="mb-1 block text-[11px] font-medium text-zinc-600">RW Terdampak</label>
                            <input type="number" id="rw_terdampak" name="rw_terdampak" min="0"
                                   value="{{ old('rw_terdampak', $alternatif->rw_terdampak) }}"
                                   class="w-full rounded-md border border-zinc-300 bg-white px-2.5 py-1.5 font-mono text-xs tabular-nums">
                        </div>
                        <div>
                            <label for="total_rw" class="mb-1 block text-[11px] font-medium text-zinc-600">Total RW</label>
                            <input type="number" id="total_rw" name="total_rw" min="1"
                                   value="{{ old('total_rw', $alternatif->total_rw) }}"
                                   class="w-full rounded-md border border-zinc-300 bg-white px-2.5 py-1.5 font-mono text-xs tabular-nums">
                        </div>
                        <div class="col-span-2 sm:col-span-3">
                            <label for="jarak_km" class="mb-1 block text-[11px] font-medium text-zinc-600">Jarak dari Gudang Utama BPBD (km)</label>
                            <input type="number" step="0.01" id="jarak_km" name="jarak_km" min="0"
                                   value="{{ old('jarak_km', $alternatif->jarak_km) }}"
                                   class="w-full rounded-md border border-zinc-300 bg-white px-2.5 py-1.5 font-mono text-xs tabular-nums">
                        </div>
                    </div>
                </div>

                <div>
                    <label for="catatan" class="mb-1 block text-xs font-semibold text-zinc-700">Catatan Lapangan TRC</label>
                    <textarea id="catatan" name="catatan" rows="2" maxlength="1000"
                              class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-xs focus:border-zinc-900 focus:outline-none">{{ old('catatan', $alternatif->catatan) }}</textarea>
                </div>

                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 text-xs font-medium text-zinc-700">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $alternatif->is_active)) class="h-4 w-4 rounded border-zinc-300">
                    <span>Sertakan lokasi ini dalam perhitungan prioritas distribusi ARAS</span>
                </label>
            </div>

            {{-- Right Column: Dynamic Criteria Inputs with Real-Time Scale Preview --}}
            <div class="surface flex flex-col justify-between p-5 lg:col-span-6">
                <div>
                    <div class="mb-4 border-b border-zinc-100 pb-2.5">
                        <h2 class="text-sm font-bold text-zinc-950">2. Nilai Kriteria Penilaian ({{ $kriterias->count() }} Kriteria Aktif)</h2>
                        <p class="text-[11px] text-zinc-500">Masukkan angka riil lapangan — konversi ke Skala 1–5 langsung tampil otomatis di setiap baris.</p>
                    </div>

                    <div class="space-y-3">
                        @foreach ($kriterias as $k)
                            @php
                                $val = old("nilai.{$k->id}", $existingNilai[$k->id] ?? '');
                            @endphp
                            <div class="rounded-lg border border-zinc-200 bg-zinc-50/60 p-3.5">
                                <div class="mb-1.5 flex items-center justify-between gap-2">
                                    <label for="nilai-{{ $k->id }}" class="text-xs font-bold text-zinc-900">
                                        <span class="rounded bg-zinc-900 px-1.5 py-0.5 font-mono text-[10px] text-white">{{ $k->kode }}</span>
                                        <span class="ml-1">{{ $k->nama }}</span>
                                    </label>
                                    <span class="font-mono text-[10px] font-semibold {{ $k->sifat === 'benefit' ? 'text-emerald-700' : 'text-orange-700' }}">
                                        {{ $k->sifat === 'benefit' ? '↑ Benefit' : '↓ Cost' }} · {{ $k->satuan }}
                                    </span>
                                </div>

                                <div class="flex items-center gap-2.5">
                                    <div class="relative flex-1">
                                        <input type="number" step="0.01" min="0" required
                                               id="nilai-{{ $k->id }}"
                                               name="nilai[{{ $k->id }}]"
                                               data-posko-nilai="{{ $k->id }}"
                                               data-kriteria-kode="{{ $k->kode }}"
                                               value="{{ $val !== '' ? rtrim(rtrim(number_format((float) $val, 4, '.', ''), '0'), '.') : '' }}"
                                               placeholder="Masukkan angka ({{ $k->satuan }})..."
                                               class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 font-mono text-xs font-bold tabular-nums focus:border-zinc-900 focus:outline-none">
                                    </div>
                                    <div data-posko-scale-preview="{{ $k->id }}"
                                         class="min-w-32 rounded-md border border-zinc-200 bg-white px-2.5 py-2 text-center font-mono text-[11px] font-semibold text-zinc-400">
                                        Menunggu input
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-end gap-2 border-t border-zinc-100 pt-4">
                    <a href="{{ route('posko.index', $backOperasiId ? ['operasi_id' => $backOperasiId] : []) }}"
                       class="rounded-lg border border-zinc-200 px-4 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50">Batal</a>
                    <button type="submit" name="after_save" value="list"
                            class="rounded-lg bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-800">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Posko' }}
                    </button>
                    @if (! $isEdit)
                        <button type="submit" name="after_save" value="aras"
                                class="rounded-lg bg-[#c2410c] px-4 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
                            Simpan &amp; Lihat Prioritas →
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
