@extends('layouts.app')

@section('title', 'Berangkatkan Armada')
@section('page_title', 'Berangkatkan Armada & Terbitkan SPP')
@section('page_subtitle', ($operasi?->kode ?? 'Operasi') . ' · ' . ($operasi?->nama ?? '') . ' — rekomendasi volume mengikuti Perka BNPB No. 23/2014 (buffer stock 3 hari)')

@section('content')
@if (! $operasi)
    <div class="surface p-8 text-center text-xs text-zinc-500">
        Belum ada operasi bencana aktif. Silakan buat operasi terlebih dahulu di
        <a href="{{ route('operasi.create') }}" class="font-semibold text-[#c2410c] underline">Manajemen Operasi</a>.
    </div>
@else
<div class="mx-auto max-w-5xl">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('pengiriman.index', ['operasi_id' => $operasi->id]) }}" class="text-xs font-semibold text-zinc-600 hover:text-zinc-950">← Kembali ke Pengiriman &amp; Armada</a>
        <span class="font-mono text-xs font-semibold text-zinc-500">Calon Nomor SPP: <strong class="text-zinc-950">{{ $nomorSpp }}</strong></span>
    </div>

    <form id="pengiriman-create-form"
          data-rankings-map='@json($rankingsByAltId)'
          action="{{ route('pengiriman.store') }}"
          method="POST">
        @csrf
        <input type="hidden" name="operasi_bencana_id" value="{{ $operasi->id }}">

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Left Column: Dispatch Form --}}
            <div class="surface space-y-5 p-6 lg:col-span-7">
                <div class="border-b border-zinc-100 pb-3">
                    <h2 class="text-sm font-bold text-zinc-950">1. Tujuan Posko &amp; Identitas Armada</h2>
                    <p class="mt-0.5 text-[11px] text-zinc-500">Pilih lokasi terdampak — rekomendasi jumlah beras, paket rentan, dan sembako otomatis terisi sesuai jumlah pengungsi &amp; C1.</p>
                </div>

                <div>
                    <label for="alternatif_id" class="mb-1 block text-xs font-semibold text-zinc-700">Lokasi / Posko Tujuan *</label>
                    <select id="alternatif_id" name="alternatif_id" required
                            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-xs font-semibold text-zinc-900 focus:border-zinc-900 focus:outline-none">
                        <option value="">-- Pilih Kelurahan / Posko --</option>
                        @foreach ($alternatifs as $alt)
                            @php $rk = $rankingsByAltId[$alt->id] ?? null; @endphp
                            <option value="{{ $alt->id }}" @selected((int) old('alternatif_id', $selectedAlt?->id) === $alt->id)>
                                @if ($rk)
                                    #{{ $rk['rank'] }} [{{ $rk['kloter'] }} · {{ number_format($rk['score'], 2, ',', '.') }}%] —
                                @endif
                                {{ $alt->kode }} · {{ $alt->nama }} ({{ number_format($alt->jumlah_pengungsi, 0, ',', '.') }} pengungsi)
                            </option>
                        @endforeach
                    </select>

                    {{-- Live ARAS Rank Summary Bar --}}
                    <div id="dispatch-rank-summary" class="mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg bg-zinc-50 px-3 py-2 font-mono text-[11px] text-zinc-600 {{ $selectedRankRow ? '' : 'hidden' }}">
                        <span>Peringkat ARAS: <strong id="dispatch-rank-val" class="text-[#c2410c]">{{ $selectedRankRow ? '#' . $selectedRankRow['rank'] : '—' }}</strong></span>
                        <span class="text-zinc-300">·</span>
                        <span>Skor Ki: <strong id="dispatch-score-val" class="text-zinc-950">{{ $selectedRankRow ? number_format($selectedRankRow['score_percent'], 2, ',', '.') . '%' : '—' }}</strong></span>
                        <span class="text-zinc-300">·</span>
                        <span>Kloter: <strong id="dispatch-kloter-val" class="text-zinc-950">{{ ($selectedRankRow['kloter'] ?? null)?->kode ?? '—' }}</strong></span>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="armada" class="mb-1 block text-xs font-semibold text-zinc-700">Armada / Kendaraan *</label>
                        <input type="text" id="armada" name="armada" required maxlength="120"
                               value="{{ old('armada', 'Truk Logistik BPBD 01') }}"
                               placeholder="Contoh: Truk Logistik BPBD 01"
                               class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-xs font-semibold focus:border-zinc-900 focus:outline-none">
                        <div class="mt-1.5 flex flex-wrap gap-1">
                            @foreach (['Truk Logistik BPBD 01', 'Truk Logistik BPBD 02', 'Double Cabin Rescue', 'Perahu Karet LCR'] as $fleetPreset)
                                <button type="button" onclick="document.getElementById('armada').value = @js($fleetPreset)"
                                        class="rounded border border-zinc-200 bg-zinc-50 px-2 py-0.5 text-[10px] font-medium text-zinc-600 hover:border-zinc-400 hover:text-zinc-950">
                                    {{ $fleetPreset }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label for="penanggung_jawab" class="mb-1 block text-xs font-semibold text-zinc-700">Komandan Regu / Pengemudi</label>
                        <input type="text" id="penanggung_jawab" name="penanggung_jawab" maxlength="120"
                               value="{{ old('penanggung_jawab') }}"
                               placeholder="Contoh: Regu TRC Sektor Timur"
                               class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-xs focus:border-zinc-900 focus:outline-none">
                    </div>
                </div>

                <div class="border-t border-zinc-100 pt-4">
                    <h2 class="text-sm font-bold text-zinc-950">2. Muatan Logistik Darurat</h2>
                    <p class="mt-0.5 text-[11px] text-zinc-500">
                        Standar konsumsi beras: <span class="font-mono font-semibold">{{ $settings['konsumsi_beras_per_jiwa'] ?? '0.40' }} kg/jiwa/hari</span> × 3 hari (dibulatkan per karung 25 kg).
                    </p>

                    <div class="mt-3 grid grid-cols-1 gap-3.5 sm:grid-cols-3">
                        <div>
                            <label for="volume_beras_kg" class="mb-1 block text-xs font-semibold text-zinc-700">Volume Beras (kg) *</label>
                            <input type="number" step="1" min="0" max="100000" required
                                   id="volume_beras_kg" name="volume_beras_kg"
                                   value="{{ old('volume_beras_kg', $rekomendasiBeras) }}"
                                   class="w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-sm font-bold tabular-nums focus:border-zinc-900 focus:outline-none">
                            <p class="mt-1 text-[10px] text-zinc-500">Langsung memperbarui C3 saat diterima</p>
                        </div>
                        <div>
                            <label for="paket_rentan" class="mb-1 block text-xs font-semibold text-zinc-700">Paket Rentan *</label>
                            <input type="number" step="1" min="0" max="50000" required
                                   id="paket_rentan" name="paket_rentan"
                                   value="{{ old('paket_rentan', $rekomendasiRentan) }}"
                                   class="w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-sm font-bold tabular-nums focus:border-zinc-900 focus:outline-none">
                            <p class="mt-1 text-[10px] text-zinc-500">Balita, lansia &amp; ibu hamil</p>
                        </div>
                        <div>
                            <label for="paket_sembako" class="mb-1 block text-xs font-semibold text-zinc-700">Paket Sembako *</label>
                            <input type="number" step="1" min="0" max="50000" required
                                   id="paket_sembako" name="paket_sembako"
                                   value="{{ old('paket_sembako', $rekomendasiSembako) }}"
                                   class="w-full rounded-lg border border-zinc-300 px-3 py-2 font-mono text-sm font-bold tabular-nums focus:border-zinc-900 focus:outline-none">
                            <p class="mt-1 text-[10px] text-zinc-500">Estimasi paket per keluarga</p>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="catatan" class="mb-1 block text-xs font-semibold text-zinc-700">Catatan / Instruksi Rute Armada</label>
                    <textarea id="catatan" name="catatan" rows="2" maxlength="1000"
                              placeholder="Contoh: Akses jalan utama tergenang 60 cm, gunakan rute alternatif lewat Jl. Jatinegara Barat."
                              class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-xs focus:border-zinc-900 focus:outline-none">{{ old('catatan') }}</textarea>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-zinc-100 pt-4">
                    <a href="{{ route('pengiriman.index', ['operasi_id' => $operasi->id]) }}"
                       class="rounded-lg border border-zinc-200 px-4 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50">
                        Batal
                    </a>
                    <button type="submit"
                            class="rounded-lg bg-[#c2410c] px-5 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
                        Terbitkan SPP &amp; Berangkatkan Armada →
                    </button>
                </div>
            </div>

            {{-- Right Column: Operational Closed-Loop Explainer & Warehouse Context --}}
            <div class="space-y-5 lg:col-span-5">
                <div class="surface p-5">
                    <div class="font-mono text-[10px] font-bold tracking-wider text-zinc-400 uppercase">Gudang Pemberangkatan</div>
                    <div class="mt-1.5 text-sm font-bold text-zinc-950">{{ $settings['nama_instansi'] ?? 'BPBD Provinsi DKI Jakarta' }}</div>
                    <div class="mt-0.5 text-xs text-zinc-600">{{ $settings['nama_gudang_utama'] ?? 'Gudang Logistik BPBD' }}</div>
                    <div class="mt-3 border-t border-zinc-100 pt-3 font-mono text-[11px] text-zinc-500">
                        <div>Operasi: <strong class="text-zinc-900">{{ $operasi->kode }}</strong></div>
                        <div class="mt-0.5">Nomor SPP: <strong class="text-zinc-900">{{ $nomorSpp }}</strong></div>
                    </div>
                </div>

                <div class="surface p-5">
                    <h3 class="text-xs font-bold text-zinc-950">Alur Otomatis Setelah Pemberangkatan</h3>
                    <ol class="mt-3 space-y-3 text-xs text-zinc-600">
                        <li class="flex items-start gap-2.5">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-zinc-900 font-mono text-[10px] font-bold text-white">1</span>
                            <div>
                                <strong class="text-zinc-900">Terbit Surat Perintah Pengiriman (SPP)</strong>
                                <p class="mt-0.5 text-[11px] text-zinc-500">Manifest resmi siap dicetak untuk diserahkan ke komandan regu dan posko penerima.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-amber-500 font-mono text-[10px] font-bold text-white">2</span>
                            <div>
                                <strong class="text-zinc-900">Status Posko → Armada Di Jalan</strong>
                                <p class="mt-0.5 text-[11px] text-zinc-500">Mencegah pengiriman ganda oleh petugas lain selama truk masih di rute banjir.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-600 font-mono text-[10px] font-bold text-white">3</span>
                            <div>
                                <strong class="text-zinc-900">Konfirmasi Diterima → Stok C3 Naik Otomatis</strong>
                                <p class="mt-0.5 text-[11px] text-zinc-500">Beras yang tiba ditambahkan ke stok posko, ketahanan stok (C3) dihitung ulang, dan peringkat ARAS otomatis memprioritaskan posko kritis berikutnya.</p>
                            </div>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </form>
</div>
@endif
@endsection
