@extends('layouts.app')

@section('title', 'Pengiriman & Armada')
@section('page_title', 'Pengiriman Logistik & Kendali Armada')
@section('page_subtitle', ($operasi?->kode ?? 'Operasi') . ' · ' . ($operasi?->nama ?? 'Belum ada operasi aktif') . ' — konfirmasi penerimaan memperbarui stok C3 otomatis')

@section('content')
@php
    $statusDot = [
        \App\Models\PengirimanLogistik::STATUS_PERJALANAN => ['dot' => 'bg-amber-500', 'text' => 'text-amber-700'],
        \App\Models\PengirimanLogistik::STATUS_DITERIMA => ['dot' => 'bg-emerald-600', 'text' => 'text-emerald-700'],
        \App\Models\PengirimanLogistik::STATUS_DIBATALKAN => ['dot' => 'bg-zinc-400', 'text' => 'text-zinc-500'],
    ];
    $kloterDot = [
        'rose' => 'bg-red-600',
        'amber' => 'bg-amber-500',
        'emerald' => 'bg-emerald-600',
        'sky' => 'bg-sky-600',
        'indigo' => 'bg-indigo-600',
        'slate' => 'bg-zinc-500',
    ];
@endphp

{{-- Unified Single-Row Toolbar: Status Tabs + Live Search on Left, Primary CTA on Right --}}
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2.5">
        <div data-async-region="pengiriman-status-tabs" class="inline-flex flex-wrap rounded-lg border border-zinc-200 bg-white p-0.5 text-xs font-semibold">
            @foreach ([
                '' => 'Semua',
                'dalam_perjalanan' => 'Di Jalan (' . $summary['dalam_perjalanan'] . ')',
                'diterima' => 'Diterima (' . $summary['diterima'] . ')',
                'dibatalkan' => 'Dibatalkan',
            ] as $stKey => $stLabel)
                <a href="{{ route('pengiriman.index', array_filter(['operasi_id' => $operasi?->id, 'status' => $stKey, 'q' => $search])) }}"
                   data-async-link
                   data-async-targets="pengiriman-status-tabs,pengiriman-search-wrap,pengiriman-body"
                   class="rounded-md px-3 py-1.5 transition {{ $statusFilter === $stKey ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:bg-zinc-50 hover:text-zinc-900' }}">
                    {{ $stLabel }}
                </a>
            @endforeach
        </div>

        <div data-async-region="pengiriman-search-wrap">
            <form action="{{ route('pengiriman.index') }}" method="GET"
                  data-async-form
                  data-async-targets="pengiriman-status-tabs,pengiriman-body"
                  class="flex items-center">
                @if ($operasi)
                    <input type="hidden" name="operasi_id" value="{{ $operasi->id }}">
                @endif
                @if ($statusFilter !== '')
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif
                <input type="search" name="q" value="{{ $search }}" data-async-search
                       placeholder="Cari SPP, posko, armada..."
                       autocomplete="off"
                       class="w-48 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-xs focus:border-zinc-900 focus:outline-none">
            </form>
        </div>
    </div>

    <div data-async-region="pengiriman-actions" class="flex flex-wrap items-center gap-2">
        <a href="{{ route('pengiriman.create', $operasi ? ['operasi_id' => $operasi->id] : []) }}"
           class="inline-flex items-center gap-1.5 rounded-lg bg-[#c2410c] px-4 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            <span>Berangkatkan Armada</span>
        </a>
    </div>
</div>

<div data-async-region="pengiriman-body">
{{-- 1. CLEAN 4-METRIC FLEET PULSE --}}
<div class="surface mb-6 grid grid-cols-2 divide-y divide-zinc-100 sm:grid-cols-4 sm:divide-x sm:divide-y-0">
    <div class="p-4">
        <div class="font-mono text-[10px] font-semibold tracking-wider text-zinc-400 uppercase">Armada Di Jalan</div>
        <div class="mt-1.5 flex items-baseline gap-1.5">
            <span class="font-mono text-2xl font-bold tabular-nums {{ $summary['dalam_perjalanan'] > 0 ? 'text-amber-700' : 'text-zinc-300' }}">{{ $summary['dalam_perjalanan'] }}</span>
            <span class="text-xs text-zinc-500">unit</span>
        </div>
        <div class="mt-0.5 font-mono text-[11px] text-zinc-400 tabular-nums">
            {{ number_format($summary['beras_di_jalan_kg'], 0, ',', '.') }} kg di perjalanan
        </div>
    </div>
    <div class="p-4">
        <div class="font-mono text-[10px] font-semibold tracking-wider text-zinc-400 uppercase">Selesai Diterima</div>
        <div class="mt-1.5 flex items-baseline gap-1.5">
            <span class="font-mono text-2xl font-bold tabular-nums {{ $summary['diterima'] > 0 ? 'text-emerald-700' : 'text-zinc-300' }}">{{ $summary['diterima'] }}</span>
            <span class="text-xs text-zinc-500">SPP</span>
        </div>
        <div class="mt-0.5 text-[11px] text-zinc-400">Stok C3 diperbarui</div>
    </div>
    <div class="p-4">
        <div class="font-mono text-[10px] font-semibold tracking-wider text-zinc-400 uppercase">Beras Tersalurkan</div>
        <div class="mt-1.5 flex items-baseline gap-1.5">
            <span class="font-mono text-2xl font-bold tabular-nums {{ $summary['total_beras_kg'] > 0 ? 'text-zinc-950' : 'text-zinc-300' }}">{{ number_format($summary['total_beras_kg'], 0, ',', '.') }}</span>
            <span class="text-xs text-zinc-500">kg</span>
        </div>
        <div class="mt-0.5 font-mono text-[11px] text-zinc-400 tabular-nums">
            ≈ {{ number_format((int) ceil($summary['total_beras_kg'] / 25), 0, ',', '.') }} karung @ 25 kg
        </div>
    </div>
    <div class="p-4">
        <div class="font-mono text-[10px] font-semibold tracking-wider text-zinc-400 uppercase">Paket Rentan</div>
        <div class="mt-1.5 flex items-baseline gap-1.5">
            <span class="font-mono text-2xl font-bold tabular-nums {{ $summary['total_paket_rentan'] > 0 ? 'text-zinc-950' : 'text-zinc-300' }}">{{ number_format($summary['total_paket_rentan'], 0, ',', '.') }}</span>
            <span class="text-xs text-zinc-500">paket</span>
        </div>
        <div class="mt-0.5 text-[11px] text-zinc-400">Balita, lansia &amp; ibu hamil</div>
    </div>
</div>

{{-- 2. PRIMARY FOCUS: SHIPMENTS & SPP TABLE (Uncluttered 1-Action Rows + Overflow Menu) --}}
<div class="surface mb-6 overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 px-5 py-3.5">
        <h2 class="text-sm font-bold text-zinc-950">Surat Perintah Pengiriman (SPP)</h2>
        <span class="font-mono text-[11px] text-zinc-400">{{ $pengirimans->count() }} pengiriman</span>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-zinc-100 text-xs">
            <thead class="bg-zinc-50/70 text-left font-mono text-[10px] font-semibold tracking-wider text-zinc-400 uppercase">
                <tr>
                    <th class="px-5 py-3">SPP &amp; Waktu</th>
                    <th class="px-3.5 py-3">Tujuan Posko</th>
                    <th class="px-3.5 py-3">Armada &amp; Muatan</th>
                    <th class="px-3.5 py-3">Dampak Stok (C3)</th>
                    <th class="px-3.5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 bg-white">
                @forelse ($pengirimans as $p)
                    @php
                        $stStyle = $statusDot[$p->status] ?? ['dot' => 'bg-zinc-400', 'text' => 'text-zinc-600'];
                    @endphp
                    <tr class="hover:bg-zinc-50/70">
                        <td class="px-5 py-3.5">
                            <a href="{{ route('pengiriman.show', $p) }}" class="font-mono text-xs font-bold text-zinc-950 hover:text-[#c2410c]">
                                {{ $p->nomor_spp }}
                            </a>
                            <div class="mt-0.5 font-mono text-[10px] text-zinc-400">
                                {{ $p->waktu_berangkat?->format('d/m/Y H:i') ?? '—' }}
                            </div>
                        </td>
                        <td class="px-3.5 py-3.5">
                            <div class="flex items-center gap-1.5">
                                <span class="font-bold text-zinc-950">{{ $p->alternatif?->nama ?? 'Lokasi dihapus' }}</span>
                                <span class="font-mono text-[10px] text-zinc-400">{{ $p->alternatif?->kode }}</span>
                            </div>
                            <div class="mt-0.5 text-[11px] text-zinc-400">
                                {{ $p->kloter_kode ?? '-' }}
                                @if ($p->skor_aras_saat_kirim !== null)
                                    · Ki {{ number_format((float) $p->skor_aras_saat_kirim, 2, ',', '.') }}%
                                @endif
                            </div>
                        </td>
                        <td class="px-3.5 py-3.5">
                            <div class="font-semibold text-zinc-900">{{ $p->armada }}</div>
                            <div class="mt-0.5 font-mono text-[11px] text-zinc-500 tabular-nums">
                                <strong class="text-zinc-800">{{ number_format((float) $p->volume_beras_kg, 0, ',', '.') }} kg</strong> beras · {{ $p->paket_rentan }} rentan · {{ $p->paket_sembako }} sembako
                            </div>
                        </td>
                        <td class="px-3.5 py-3.5 font-mono text-[11px] tabular-nums">
                            @if ($p->status === \App\Models\PengirimanLogistik::STATUS_DITERIMA && $p->c3_sebelum !== null && $p->c3_sesudah !== null)
                                <div class="font-bold text-emerald-700">
                                    {{ number_format((float) $p->c3_sebelum, 2, ',', '.') }} → {{ number_format((float) $p->c3_sesudah, 2, ',', '.') }} hr
                                </div>
                                <div class="font-sans text-[10px] text-zinc-400">{{ $p->penerima_posko ?: 'Terkonfirmasi' }}</div>
                            @elseif ($p->c3_sebelum !== null)
                                <div class="text-zinc-600">{{ number_format((float) $p->c3_sebelum, 2, ',', '.') }} hr</div>
                                <div class="font-sans text-[10px] text-zinc-400">Menunggu tiba</div>
                            @else
                                <span class="text-zinc-400">—</span>
                            @endif
                        </td>
                        <td class="px-3.5 py-3.5">
                            <span class="inline-flex items-center gap-1.5 font-mono text-[11px] font-bold {{ $stStyle['text'] }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $stStyle['dot'] }}"></span>
                                {{ $p->status_label }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center gap-2">
                                @if ($p->status === \App\Models\PengirimanLogistik::STATUS_PERJALANAN)
                                    <form action="{{ route('pengiriman.terima', $p) }}" method="POST"
                                          onsubmit="return confirm('Konfirmasi bantuan {{ $p->nomor_spp }} telah diterima di {{ $p->alternatif?->nama }}? Stok beras & C3 akan naik otomatis.')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="rounded-md bg-emerald-700 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-emerald-800">
                                            ✓ Terima
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('pengiriman.show', $p) }}"
                                       class="text-xs font-semibold text-zinc-700 hover:text-[#c2410c]">
                                        Lihat SPP →
                                    </a>
                                @endif

                                <div class="relative" data-dropdown>
                                    <button type="button" data-dropdown-trigger aria-label="Opsi {{ $p->nomor_spp }}"
                                            class="flex h-7 w-7 items-center justify-center rounded-md text-zinc-400 hover:bg-zinc-100 hover:text-zinc-900">
                                        <i data-lucide="more-horizontal" class="h-4 w-4"></i>
                                    </button>
                                    <div data-dropdown-menu
                                         class="hidden absolute right-0 z-30 mt-1 w-44 overflow-hidden rounded-xl border border-zinc-200 bg-white p-1 text-left shadow-xl shadow-zinc-950/10">
                                        <a href="{{ route('pengiriman.show', $p) }}"
                                           class="block rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-700 hover:bg-zinc-50 hover:text-zinc-950">
                                            Detail &amp; Cetak SPP
                                        </a>
                                        @if ($p->status === \App\Models\PengirimanLogistik::STATUS_PERJALANAN)
                                            <div class="my-1 border-t border-zinc-100"></div>
                                            <form action="{{ route('pengiriman.batalkan', $p) }}" method="POST"
                                                  onsubmit="return confirm('Batalkan pengiriman {{ $p->nomor_spp }}?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="w-full rounded-lg px-3 py-1.5 text-left text-xs font-semibold text-red-600 hover:bg-red-50">
                                                    Batalkan Pengiriman
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <div class="text-xs font-bold text-zinc-800">Belum ada pengiriman logistik pada filter ini</div>
                            <p class="mt-1 text-xs text-zinc-400">Klik <strong>Berangkatkan Armada</strong> atau pilih lokasi dari antrean prioritas di bawah.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- 3. SUPPORTING QUICK DISPATCH QUEUE --}}
@if (! empty($antreanPrioritas) && $operasi)
    <div class="surface p-5">
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-zinc-950">Antrean Prioritas Siap Berangkat</h3>
                <p class="text-xs text-zinc-500">5 titik teratas berdasarkan skor ARAS yang belum dikirimi armada.</p>
            </div>
            <a href="{{ route('aras.index', ['operasi_id' => $operasi->id]) }}" class="text-xs font-semibold text-[#c2410c] hover:underline">Lihat semua peringkat →</a>
        </div>
        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-5">
            @foreach ($antreanPrioritas as $row)
                @php
                    $alt = $row['alternatif'];
                    $kl = $row['kloter'];
                @endphp
                <div class="flex flex-col justify-between rounded-lg border border-zinc-200/80 bg-zinc-50/50 p-3">
                    <div>
                        <div class="flex items-center justify-between gap-1 font-mono text-[10px]">
                            <span class="font-bold text-[#c2410c]">#{{ $row['rank'] }} · {{ $alt->kode }}</span>
                            <span class="inline-flex items-center gap-1 font-bold text-zinc-600">
                                <span class="h-1.5 w-1.5 rounded-full {{ $kloterDot[$kl?->warna ?? 'slate'] ?? 'bg-zinc-500' }}"></span>
                                {{ $kl?->kode ?? '-' }}
                            </span>
                        </div>
                        <div class="mt-1 truncate text-xs font-bold text-zinc-950" title="{{ $alt->nama }}">{{ $alt->nama }}</div>
                        <div class="mt-0.5 font-mono text-[10px] text-zinc-400 tabular-nums">
                            Ki {{ number_format($row['score_percent'], 2, ',', '.') }}% · {{ number_format($alt->jumlah_pengungsi, 0, ',', '.') }} jiwa
                        </div>
                    </div>
                    <div class="mt-3 flex items-center justify-between border-t border-zinc-200/60 pt-2">
                        <span class="text-[10px] text-zinc-400">
                            {{ $alt->status_distribusi === \App\Models\Alternatif::STATUS_TERSUPLAI ? 'Suplai ulang' : 'Menunggu' }}
                        </span>
                        <a href="{{ route('pengiriman.create', ['operasi_id' => $operasi->id, 'alternatif_id' => $alt->id]) }}"
                           class="text-[11px] font-bold text-zinc-900 hover:text-[#c2410c]">
                            Kirim →
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
</div>
@endsection
