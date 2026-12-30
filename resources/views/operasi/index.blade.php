@extends('layouts.app')

@section('title', 'Operasi Bencana')
@section('page_title', 'Manajemen Operasi Tanggap Darurat Bencana')
@section('page_subtitle', 'Kelola operasi tanggap darurat yang sedang berjalan serta arsip kejadian yang telah selesai')

@section('content')
{{-- Unified Top Bar: Berjalan / Arsip / Semua Tabs (Async) + Primary CTA --}}
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div data-async-region="operasi-tabs" class="inline-flex flex-wrap rounded-lg border border-zinc-200 bg-white p-0.5 text-xs font-semibold">
        <a href="{{ route('operasi.index', ['tab' => 'berjalan']) }}"
           data-async-link data-async-targets="operasi-tabs,operasi-list"
           class="inline-flex items-center gap-1.5 rounded-md px-3.5 py-1.5 transition {{ $tab === 'berjalan' ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:bg-zinc-50 hover:text-zinc-950' }}">
            <span class="h-1.5 w-1.5 rounded-full {{ $counts['berjalan'] > 0 ? ($tab === 'berjalan' ? 'bg-red-400' : 'bg-red-600') : 'bg-zinc-400' }}"></span>
            <span>Berjalan ({{ $counts['berjalan'] }})</span>
        </a>
        <a href="{{ route('operasi.index', ['tab' => 'arsip']) }}"
           data-async-link data-async-targets="operasi-tabs,operasi-list"
           class="inline-flex items-center gap-1.5 rounded-md px-3.5 py-1.5 transition {{ $tab === 'arsip' ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:bg-zinc-50 hover:text-zinc-950' }}">
            <i data-lucide="archive" class="h-3.5 w-3.5 {{ $tab === 'arsip' ? 'text-zinc-300' : 'text-zinc-400' }}"></i>
            <span>Arsip ({{ $counts['arsip'] }})</span>
        </a>
        <a href="{{ route('operasi.index', ['tab' => 'semua']) }}"
           data-async-link data-async-targets="operasi-tabs,operasi-list"
           class="rounded-md px-3.5 py-1.5 transition {{ $tab === 'semua' ? 'bg-zinc-900 text-white' : 'text-zinc-600 hover:bg-zinc-50 hover:text-zinc-950' }}">
            Semua ({{ $counts['semua'] }})
        </a>
    </div>

    <a href="{{ route('operasi.create') }}"
       class="inline-flex items-center gap-1.5 rounded-lg bg-[#c2410c] px-4 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
        <i data-lucide="plus" class="h-4 w-4"></i>
        <span>Buka Operasi Baru</span>
    </a>
</div>

<div data-async-region="operasi-list">
    @php
        $groups = $tab === 'semua'
            ? [
                ['label' => 'Operasi Sedang Berjalan', 'isArchiveGroup' => false, 'items' => $operasis->whereIn('status', [\App\Models\OperasiBencana::STATUS_AKTIF, \App\Models\OperasiBencana::STATUS_SIAGA])->values()],
                ['label' => 'Arsip Operasi Selesai', 'isArchiveGroup' => true, 'items' => $operasis->where('status', \App\Models\OperasiBencana::STATUS_SELESAI)->values()],
            ]
            : [
                ['label' => null, 'isArchiveGroup' => $tab === 'arsip', 'items' => $operasis],
            ];
    @endphp

    @if ($operasis->isEmpty())
        <div class="surface p-10 text-center">
            @if ($tab === 'arsip')
                <div class="mx-auto mb-2.5 flex h-10 w-10 items-center justify-center rounded-full bg-zinc-100 text-zinc-400">
                    <i data-lucide="archive" class="h-5 w-5"></i>
                </div>
                <div class="text-sm font-bold text-zinc-900">Belum Ada Operasi di Arsip</div>
                <p class="mx-auto mt-1 max-w-md text-xs text-zinc-500">
                    Operasi yang sudah ditutup melalui menu <strong>⋯ → Tutup &amp; Arsipkan</strong> akan tersimpan rapi di sini sebagai riwayat distribusi BPBD.
                </p>
            @else
                <div class="text-sm font-bold text-zinc-900">Tidak Ada Operasi Sedang Berjalan</div>
                <p class="mt-1 text-xs text-zinc-500">Buka operasi tanggap darurat baru atau buka kembali operasi lama dari tab Arsip.</p>
                <div class="mt-4 flex justify-center gap-2">
                    <a href="{{ route('operasi.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-[#c2410c] px-4 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
                        <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                        <span>Buka Operasi Baru</span>
                    </a>
                    @if ($counts['arsip'] > 0)
                        <a href="{{ route('operasi.index', ['tab' => 'arsip']) }}"
                           data-async-link data-async-targets="operasi-tabs,operasi-list"
                           class="rounded-lg border border-zinc-200 bg-white px-4 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50">
                            Lihat Arsip ({{ $counts['arsip'] }})
                        </a>
                    @endif
                </div>
            @endif
        </div>
    @else
        <div class="space-y-7">
            @foreach ($groups as $group)
                @if ($group['items']->isNotEmpty())
                    <div>
                        @if ($group['label'])
                            <div class="mb-3 flex items-center gap-2 font-mono text-[10px] font-bold tracking-wider uppercase {{ $group['isArchiveGroup'] ? 'text-zinc-400' : 'text-zinc-600' }}">
                                @if ($group['isArchiveGroup'])
                                    <i data-lucide="archive" class="h-3.5 w-3.5"></i>
                                @else
                                    <span class="h-1.5 w-1.5 rounded-full bg-red-600"></span>
                                @endif
                                <span>{{ $group['label'] }} ({{ $group['items']->count() }})</span>
                                <span class="h-px flex-1 bg-zinc-200"></span>
                            </div>
                        @endif

                        <div class="space-y-3.5">
                            @foreach ($group['items'] as $op)
                                @php
                                    $isFocused = $activeOperasi && $activeOperasi->id === $op->id;
                                    $isArchived = $op->status === \App\Models\OperasiBencana::STATUS_SELESAI;
                                    $lokasiCount = (int) $op->alternatifs_count;
                                    $pengungsiSum = (int) $op->alternatifs_sum_jumlah_pengungsi;
                                    $armadaAktif = (int) $op->pengiriman_aktif_count;
                                    $pengirimanSelesai = (int) $op->pengiriman_selesai_count;
                                @endphp
                                <article class="overflow-visible rounded-xl border transition {{ $isArchived ? 'border-zinc-200/80 bg-zinc-50/80' : 'border-zinc-200 bg-white' }} {{ $isFocused ? 'shadow-sm' : '' }}">
                                    {{-- Top Section: Identity + Primary Action & Overflow Menu --}}
                                    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-start sm:justify-between">
                                        <div class="min-w-0 flex-1">
                                            {{-- Eyebrow Status Line --}}
                                            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 font-mono text-[11px]">
                                                <span class="font-bold {{ $isArchived ? 'text-zinc-500' : 'text-zinc-900' }}">{{ $op->kode }}</span>
                                                <span class="text-zinc-300">·</span>

                                                @if ($isArchived)
                                                    <span class="inline-flex items-center gap-1 rounded bg-zinc-200/80 px-1.5 py-0.5 text-[10px] font-bold text-zinc-600">
                                                        <i data-lucide="archive" class="h-3 w-3"></i>
                                                        ARSIP · SELESAI
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1.5 font-semibold {{ $op->status === 'aktif' ? 'text-red-700' : 'text-amber-700' }}">
                                                        <span class="h-1.5 w-1.5 rounded-full {{ $op->status === 'aktif' ? 'bg-red-600' : 'bg-amber-500' }}"></span>
                                                        {{ $op->status_label }}
                                                    </span>
                                                @endif

                                                @if ($isFocused)
                                                    <span class="text-zinc-300">·</span>
                                                    <span class="font-bold {{ $isArchived ? 'text-zinc-700' : 'text-[#c2410c]' }}">
                                                        {{ $isArchived ? 'ARSIP SEDANG DIBUKA' : 'SEDANG DIBUKA' }}
                                                    </span>
                                                @endif
                                            </div>

                                            {{-- Primary Title --}}
                                            <h2 class="mt-1.5 text-base font-bold tracking-tight sm:text-[17px] {{ $isArchived ? 'text-zinc-700' : 'text-zinc-950' }}">
                                                {{ $op->nama }}
                                            </h2>

                                            {{-- Contextual Metadata --}}
                                            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-zinc-500">
                                                <span>{{ $op->wilayah }}</span>
                                                <span class="text-zinc-300">·</span>
                                                <span class="font-mono text-[11px]">
                                                    {{ $op->tanggal_mulai?->format('d/m/Y') }}
                                                    @if ($op->tanggal_selesai)
                                                        — {{ $op->tanggal_selesai->format('d/m/Y') }}
                                                    @else
                                                        — Berlangsung
                                                    @endif
                                                </span>
                                            </div>

                                            @if ($op->keterangan)
                                                <p class="mt-2 max-w-2xl text-xs leading-relaxed text-zinc-500">{{ $op->keterangan }}</p>
                                            @endif
                                        </div>

                                        {{-- Action Hierarchy: Clear Distinction for Active vs Archive --}}
                                        <div class="flex shrink-0 items-center gap-2">
                                            @if ($isArchived)
                                                @if ($isFocused)
                                                    <a href="{{ route('aras.index', ['operasi_id' => $op->id]) }}"
                                                       class="rounded-lg border border-zinc-300 bg-white px-4 py-2 text-xs font-semibold text-zinc-800 hover:bg-zinc-100">
                                                        Lihat Laporan Arsip →
                                                    </a>
                                                @else
                                                    <form action="{{ route('operasi.switch', $op) }}" method="POST">
                                                        @csrf
                                                        <button type="submit"
                                                                class="rounded-lg border border-zinc-300 bg-white px-4 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-100 hover:text-zinc-950">
                                                            Buka Arsip →
                                                        </button>
                                                    </form>
                                                @endif
                                            @else
                                                @if ($isFocused)
                                                    @if ($lokasiCount > 0)
                                                        <a href="{{ route('aras.index', ['operasi_id' => $op->id]) }}"
                                                           class="rounded-lg bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-800">
                                                            Lihat Prioritas →
                                                        </a>
                                                    @else
                                                        <a href="{{ route('posko.create', ['operasi_id' => $op->id]) }}"
                                                           class="rounded-lg bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-800">
                                                            + Catat Posko Pertama
                                                        </a>
                                                    @endif
                                                @else
                                                    <form action="{{ route('operasi.switch', $op) }}" method="POST">
                                                        @csrf
                                                        <button type="submit"
                                                                class="rounded-lg bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-[#c2410c]">
                                                            Buka Operasi →
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif

                                            {{-- Secondary / Destructive Overflow Menu --}}
                                            <div class="relative" data-dropdown>
                                                <button type="button" data-dropdown-trigger aria-label="Opsi operasi {{ $op->kode }}"
                                                        class="flex h-8 w-8 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-950">
                                                    <i data-lucide="more-horizontal" class="h-4 w-4"></i>
                                                </button>

                                                <div data-dropdown-menu
                                                     class="hidden absolute right-0 z-30 mt-1.5 w-48 overflow-hidden rounded-xl border border-zinc-200 bg-white p-1 shadow-xl shadow-zinc-950/10">
                                                    <a href="{{ route('posko.index', ['operasi_id' => $op->id]) }}"
                                                       class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-zinc-700 hover:bg-zinc-50 hover:text-zinc-950">
                                                        <i data-lucide="map-pin" class="h-3.5 w-3.5 text-zinc-400"></i>
                                                        <span>Posko &amp; Kaji Cepat</span>
                                                    </a>
                                                    <a href="{{ route('operasi.edit', $op) }}"
                                                       class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-zinc-700 hover:bg-zinc-50 hover:text-zinc-950">
                                                        <i data-lucide="pencil" class="h-3.5 w-3.5 text-zinc-400"></i>
                                                        <span>Edit Detail Operasi</span>
                                                    </a>

                                                    @if ($isArchived)
                                                        <form action="{{ route('operasi.reopen', $op) }}" method="POST"
                                                              onsubmit="return confirm('Aktifkan kembali operasi {{ $op->kode }} dari arsip?')">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit"
                                                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold text-emerald-700 hover:bg-emerald-50">
                                                                <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i>
                                                                <span>Aktifkan Kembali</span>
                                                            </button>
                                                        </form>
                                                    @else
                                                        <form action="{{ route('operasi.close', $op) }}" method="POST"
                                                              onsubmit="return confirm('Tutup operasi {{ $op->kode }} dan pindahkan ke Arsip?')">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit"
                                                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-medium text-zinc-700 hover:bg-zinc-50 hover:text-zinc-950">
                                                                <i data-lucide="archive" class="h-3.5 w-3.5 text-zinc-400"></i>
                                                                <span>Tutup &amp; Arsipkan</span>
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if ($totalOperasis > 1)
                                                        <div class="my-1 border-t border-zinc-100"></div>
                                                        <form action="{{ route('operasi.destroy', $op) }}" method="POST"
                                                              onsubmit="return confirm('Hapus operasi {{ $op->kode }} beserta seluruh posko dan riwayat pengirimannya?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit"
                                                                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold text-red-600 hover:bg-red-50">
                                                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                                                <span>Hapus Operasi</span>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Bottom Structured 4-Column Telemetry Bar --}}
                                    <div class="grid grid-cols-2 divide-y divide-zinc-100 rounded-b-xl border-t border-zinc-100 {{ $isArchived ? 'bg-zinc-100/50' : 'bg-zinc-50/50' }} sm:grid-cols-4 sm:divide-x sm:divide-y-0">
                                        <div class="px-5 py-3">
                                            <div class="font-mono text-[10px] font-semibold tracking-wider text-zinc-400 uppercase">Lokasi Terdampak</div>
                                            <div class="mt-0.5 font-mono text-base font-bold tabular-nums {{ $lokasiCount > 0 ? ($isArchived ? 'text-zinc-700' : 'text-zinc-950') : 'text-zinc-300' }}">
                                                {{ $lokasiCount }}
                                                <span class="font-sans text-[11px] font-normal text-zinc-400">posko/kel</span>
                                            </div>
                                        </div>
                                        <div class="px-5 py-3">
                                            <div class="font-mono text-[10px] font-semibold tracking-wider text-zinc-400 uppercase">Total Pengungsi</div>
                                            <div class="mt-0.5 font-mono text-base font-bold tabular-nums {{ $pengungsiSum > 0 ? ($isArchived ? 'text-zinc-700' : 'text-zinc-950') : 'text-zinc-300' }}">
                                                {{ number_format($pengungsiSum, 0, ',', '.') }}
                                                <span class="font-sans text-[11px] font-normal text-zinc-400">jiwa</span>
                                            </div>
                                        </div>
                                        <div class="px-5 py-3">
                                            <div class="font-mono text-[10px] font-semibold tracking-wider text-zinc-400 uppercase">Armada Di Jalan</div>
                                            <div class="mt-0.5 font-mono text-base font-bold tabular-nums {{ $armadaAktif > 0 ? 'text-amber-700' : 'text-zinc-300' }}">
                                                {{ $armadaAktif }}
                                                <span class="font-sans text-[11px] font-normal text-zinc-400">unit</span>
                                            </div>
                                        </div>
                                        <div class="px-5 py-3">
                                            <div class="font-mono text-[10px] font-semibold tracking-wider text-zinc-400 uppercase">Pengiriman Diterima</div>
                                            <div class="mt-0.5 font-mono text-base font-bold tabular-nums {{ $pengirimanSelesai > 0 ? ($isArchived ? 'text-zinc-700' : 'text-emerald-700') : 'text-zinc-300' }}">
                                                {{ $pengirimanSelesai }}
                                                <span class="font-sans text-[11px] font-normal text-zinc-400">SPP</span>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</div>
@endsection
