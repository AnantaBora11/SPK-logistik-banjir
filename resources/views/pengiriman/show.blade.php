@extends('layouts.app')

@section('title', 'SPP ' . $pengiriman->nomor_spp)
@section('page_title', 'Surat Perintah Pengiriman · ' . $pengiriman->nomor_spp)
@section('page_subtitle', ($pengiriman->alternatif?->nama ?? 'Posko') . ' · ' . $pengiriman->status_label)

@section('content')
@php
    $alt = $pengiriman->alternatif;
    $op = $pengiriman->operasi;
    $karung = (int) ceil((float) $pengiriman->volume_beras_kg / 25);
    $isPerjalanan = $pengiriman->status === \App\Models\PengirimanLogistik::STATUS_PERJALANAN;
    $isDiterima = $pengiriman->status === \App\Models\PengirimanLogistik::STATUS_DITERIMA;
@endphp

<div class="mx-auto max-w-4xl">
    {{-- Screen-Only Control Bar --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 print:hidden">
        <a href="{{ route('pengiriman.index', ['operasi_id' => $pengiriman->operasi_bencana_id]) }}"
           class="text-xs font-semibold text-zinc-600 hover:text-zinc-950">← Kembali ke Daftar Pengiriman</a>

        <div class="flex flex-wrap items-center gap-2">
            @if ($isPerjalanan)
                <form action="{{ route('pengiriman.batalkan', $pengiriman) }}" method="POST"
                      onsubmit="return confirm('Batalkan pengiriman {{ $pengiriman->nomor_spp }}?')">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="rounded-lg border border-zinc-200 bg-white px-3.5 py-2 text-xs font-semibold text-red-600 hover:border-red-200 hover:bg-red-50">
                        Batalkan
                    </button>
                </form>
            @endif
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-800">
                <span>Cetak / PDF SPP</span>
            </button>
        </div>
    </div>

    {{-- Screen-Only Live Arrival Confirmation Panel --}}
    @if ($isPerjalanan)
        <div class="mb-5 rounded-xl bg-emerald-50/80 p-4 print:hidden">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="text-xs font-bold text-emerald-950">Armada Sedang Dalam Perjalanan — Konfirmasi Saat Logistik Tiba</div>
                    <p class="mt-0.5 text-[11px] text-zinc-600">
                        Saat dikonfirmasi diterima, <strong>+{{ number_format((float) $pengiriman->volume_beras_kg, 0, ',', '.') }} kg beras</strong> otomatis menambah stok posko, memperbarui ketahanan stok (C3), dan menggeser prioritas ARAS ke posko berikutnya.
                    </p>
                </div>
                <form action="{{ route('pengiriman.terima', $pengiriman) }}" method="POST" class="flex flex-wrap items-center gap-2">
                    @csrf
                    @method('PATCH')
                    <input type="text" name="penerima_posko" maxlength="120"
                           placeholder="Nama koordinator posko..."
                           class="w-48 rounded-lg border border-zinc-300 bg-white px-3 py-1.5 text-xs focus:border-zinc-900 focus:outline-none">
                    <button type="submit"
                            class="rounded-lg bg-emerald-700 px-4 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">
                        ✓ Konfirmasi Diterima
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Printable Official BPBD SPP Document --}}
    <article class="surface overflow-hidden p-6 sm:p-8 print:border-0 print:shadow-none">
        {{-- Official Header --}}
        <header class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-zinc-900 pb-4">
            <div>
                <div class="font-mono text-[10px] font-bold tracking-widest text-[#c2410c] uppercase">
                    Pusat Pengendalian Operasi Penanggulangan Bencana (PUSDALOPS-PB)
                </div>
                <h2 class="mt-1 text-lg font-extrabold tracking-tight text-zinc-950">
                    {{ strtoupper($settings['nama_instansi'] ?? 'BPBD PROVINSI DKI JAKARTA') }}
                </h2>
                <div class="text-xs text-zinc-600">{{ $settings['nama_gudang_utama'] ?? 'Gudang Logistik BPBD' }}</div>
            </div>

            <div class="text-left sm:text-right">
                <div class="font-mono text-[10px] font-bold tracking-wider text-zinc-500 uppercase">Surat Perintah Pengiriman</div>
                <div class="mt-0.5 font-mono text-base font-extrabold text-zinc-950">{{ $pengiriman->nomor_spp }}</div>
                <div class="mt-1 inline-flex items-center gap-1.5 font-mono text-[11px] font-bold {{ $isDiterima ? 'text-emerald-700' : ($isPerjalanan ? 'text-amber-700' : 'text-zinc-500') }}">
                    <span class="h-2 w-2 rounded-full {{ $isDiterima ? 'bg-emerald-600' : ($isPerjalanan ? 'bg-amber-500' : 'bg-zinc-400') }}"></span>
                    {{ strtoupper($pengiriman->status_label) }}
                </div>
            </div>
        </header>

        {{-- Operational & Destination Details --}}
        <section class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div class="space-y-2 text-xs">
                <div class="font-mono text-[10px] font-bold tracking-wider text-zinc-400 uppercase">Tujuan Distribusi</div>
                <div class="text-sm font-bold text-zinc-950">
                    {{ $alt ? ($alt->kode . ' · ' . $alt->nama) : 'Lokasi tidak ditemukan' }}
                </div>
                @if ($alt)
                    <div class="text-zinc-600">
                        {{ collect([$alt->kecamatan ? 'Kec. ' . $alt->kecamatan : null, $alt->kota_kabupaten])->filter()->join(', ') ?: '—' }}
                    </div>
                    <div class="flex flex-wrap gap-x-4 gap-y-1 font-mono text-[11px] text-zinc-700 tabular-nums">
                        <span>Pengungsi: <strong>{{ number_format($alt->jumlah_pengungsi, 0, ',', '.') }} jiwa</strong></span>
                        <span>Posko: <strong>{{ $alt->jumlah_posko }} titik</strong></span>
                    </div>
                @endif
                @if ($pengiriman->kloter_kode || $pengiriman->skor_aras_saat_kirim !== null)
                    <div class="pt-1 font-mono text-[11px] text-zinc-600">
                        Prioritas saat kirim: <strong class="text-zinc-950">{{ $pengiriman->kloter_kode ?? '-' }}</strong>
                        @if ($pengiriman->skor_aras_saat_kirim !== null)
                            · Skor ARAS <strong class="text-[#c2410c]">{{ number_format((float) $pengiriman->skor_aras_saat_kirim, 2, ',', '.') }}%</strong>
                        @endif
                    </div>
                @endif
            </div>

            <div class="space-y-2 text-xs">
                <div class="font-mono text-[10px] font-bold tracking-wider text-zinc-400 uppercase">Detail Operasi &amp; Armada</div>
                <div class="grid grid-cols-3 gap-y-1.5">
                    <span class="text-zinc-500">Operasi</span>
                    <span class="col-span-2 font-semibold text-zinc-900">{{ $op?->kode }} · {{ $op?->nama }}</span>

                    <span class="text-zinc-500">Armada</span>
                    <span class="col-span-2 font-semibold text-zinc-900">{{ $pengiriman->armada }}</span>

                    <span class="text-zinc-500">Komandan</span>
                    <span class="col-span-2 text-zinc-800">{{ $pengiriman->penanggung_jawab ?: '—' }}</span>

                    <span class="text-zinc-500">Berangkat</span>
                    <span class="col-span-2 font-mono text-zinc-800">{{ $pengiriman->waktu_berangkat?->format('d/m/Y H:i') ?? '—' }} WIB</span>

                    @if ($pengiriman->waktu_diterima)
                        <span class="text-zinc-500">Diterima</span>
                        <span class="col-span-2 font-mono font-semibold text-emerald-700">{{ $pengiriman->waktu_diterima->format('d/m/Y H:i') }} WIB</span>
                    @endif
                </div>
            </div>
        </section>

        {{-- Cargo Manifest Table --}}
        <section class="mt-6">
            <div class="mb-2 font-mono text-[10px] font-bold tracking-wider text-zinc-400 uppercase">Rincian Muatan Logistik</div>
            <table class="min-w-full divide-y divide-zinc-200 border border-zinc-200 text-xs">
                <thead class="bg-zinc-50 font-mono text-[10px] font-semibold text-zinc-500 uppercase">
                    <tr>
                        <th class="px-4 py-2.5 text-left">No</th>
                        <th class="px-4 py-2.5 text-left">Jenis Bantuan Logistik</th>
                        <th class="px-4 py-2.5 text-right">Jumlah</th>
                        <th class="px-4 py-2.5 text-left">Keterangan Satuan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 bg-white">
                    <tr>
                        <td class="px-4 py-2.5 font-mono text-zinc-500">1</td>
                        <td class="px-4 py-2.5 font-semibold text-zinc-900">Beras Cadangan Pangan Darurat (CBP)</td>
                        <td class="px-4 py-2.5 text-right font-mono font-bold text-zinc-950 tabular-nums">
                            {{ number_format((float) $pengiriman->volume_beras_kg, 0, ',', '.') }} kg
                        </td>
                        <td class="px-4 py-2.5 font-mono text-[11px] text-zinc-500">± {{ $karung }} karung @ 25 kg</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5 font-mono text-zinc-500">2</td>
                        <td class="px-4 py-2.5 font-semibold text-zinc-900">Paket Khusus Kelompok Rentan (Balita, Lansia, Ibu Hamil)</td>
                        <td class="px-4 py-2.5 text-right font-mono font-bold text-zinc-950 tabular-nums">
                            {{ number_format((int) $pengiriman->paket_rentan, 0, ',', '.') }} paket
                        </td>
                        <td class="px-4 py-2.5 text-[11px] text-zinc-500">Nutrisi tambahan, popok, selimut &amp; obat dasar</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5 font-mono text-zinc-500">3</td>
                        <td class="px-4 py-2.5 font-semibold text-zinc-900">Paket Sembako &amp; Pangan Siap Saji Keluarga</td>
                        <td class="px-4 py-2.5 text-right font-mono font-bold text-zinc-950 tabular-nums">
                            {{ number_format((int) $pengiriman->paket_sembako, 0, ',', '.') }} paket
                        </td>
                        <td class="px-4 py-2.5 text-[11px] text-zinc-500">Kebutuhan dapur umum / keluarga terdampak</td>
                    </tr>
                </tbody>
            </table>
        </section>

        {{-- Closed-Loop Stock Update Audit Block --}}
        @if ($isDiterima && $pengiriman->c3_sebelum !== null && $pengiriman->c3_sesudah !== null)
            <section class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50/50 p-4 text-xs">
                <div class="font-mono text-[10px] font-bold tracking-wider text-emerald-800 uppercase">Rekaman Umpan Balik Stok Posko (C3)</div>
                <div class="mt-1.5 flex flex-wrap items-center gap-x-6 gap-y-1 font-mono tabular-nums">
                    <span>C3 Sebelum: <strong class="text-zinc-900">{{ number_format((float) $pengiriman->c3_sebelum, 2, ',', '.') }} hari</strong></span>
                    <span>C3 Sesudah: <strong class="text-emerald-800">{{ number_format((float) $pengiriman->c3_sesudah, 2, ',', '.') }} hari</strong></span>
                    <span>Tambahan: <strong class="text-emerald-700">+{{ number_format((float) $pengiriman->c3_sesudah - (float) $pengiriman->c3_sebelum, 2, ',', '.') }} hari</strong></span>
                    @if ($pengiriman->penerima_posko)
                        <span class="font-sans text-zinc-600">Diterima oleh: <strong class="text-zinc-900">{{ $pengiriman->penerima_posko }}</strong></span>
                    @endif
                </div>
            </section>
        @endif

        @if ($pengiriman->catatan)
            <section class="mt-4 rounded-lg bg-zinc-50 px-4 py-3 text-xs text-zinc-700">
                <span class="font-semibold text-zinc-900">Catatan Lapangan:</span> {{ $pengiriman->catatan }}
            </section>
        @endif

        {{-- 3 Official Signature Blocks --}}
        <section class="mt-10 grid grid-cols-3 gap-6 border-t border-zinc-200 pt-6 text-center text-xs">
            <div>
                <div class="text-[11px] text-zinc-500">Mengetahui / Menyetujui,</div>
                <div class="font-semibold text-zinc-900">Kepala Bidang Logistik</div>
                <div class="mt-14 border-b border-dotted border-zinc-400"></div>
                <div class="mt-1 text-[10px] text-zinc-500">{{ $settings['nama_instansi'] ?? 'BPBD' }}</div>
            </div>
            <div>
                <div class="text-[11px] text-zinc-500">Yang Menyerahkan,</div>
                <div class="font-semibold text-zinc-900">Komandan Regu Armada</div>
                <div class="mt-14 border-b border-dotted border-zinc-400"></div>
                <div class="mt-1 text-[10px] text-zinc-700">{{ $pengiriman->penanggung_jawab ?: $pengiriman->armada }}</div>
            </div>
            <div>
                <div class="text-[11px] text-zinc-500">Yang Menerima di Lokasi,</div>
                <div class="font-semibold text-zinc-900">Koordinator Posko</div>
                <div class="mt-14 border-b border-dotted border-zinc-400"></div>
                <div class="mt-1 text-[10px] text-zinc-700">{{ $pengiriman->penerima_posko ?: ($alt ? 'Posko ' . $alt->nama : 'Koordinator Posko') }}</div>
            </div>
        </section>
    </article>
</div>
@endsection
