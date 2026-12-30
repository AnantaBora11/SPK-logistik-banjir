<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard Operasi') — Pusdalops Logistik BPBD</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f6f6f4] text-zinc-900">
@php
    $navOperasis = \App\Models\OperasiBencana::terbaru()->withCount('alternatifs')->get();
    $navOperasisBerjalan = $navOperasis->whereIn('status', [\App\Models\OperasiBencana::STATUS_AKTIF, \App\Models\OperasiBencana::STATUS_SIAGA])->values();
    $navOperasisArsip = $navOperasis->where('status', \App\Models\OperasiBencana::STATUS_SELESAI)->values();
    $navOperasi = \App\Models\OperasiBencana::resolveActive();
    $navIsArsip = $navOperasi && $navOperasi->status === \App\Models\OperasiBencana::STATUS_SELESAI;
    $navInstansi = (string) \App\Models\PengaturanSpk::getValue('nama_instansi', 'BPBD Provinsi DKI Jakarta');
    $navKriteriaCount = \App\Models\Kriteria::aktif()->count();
    $navPoskoCount = $navOperasi ? \App\Models\Alternatif::where('operasi_bencana_id', $navOperasi->id)->count() : 0;
    $navArmadaJalan = $navOperasi
        ? \App\Models\PengirimanLogistik::where('operasi_bencana_id', $navOperasi->id)
            ->where('status', \App\Models\PengirimanLogistik::STATUS_PERJALANAN)
            ->count()
        : 0;
    $navAhpSummary = app(\App\Services\AhpCalculatorService::class)->calculate(false);
    $isSopRoute = request()->routeIs('kriteria.*', 'ahp.*', 'sub-kriteria.*', 'kloter.*');
    $switchRedirectPath = match (true) {
        request()->routeIs('posko.index') => route('posko.index', [], false),
        request()->routeIs('aras.index') => route('aras.index', [], false),
        request()->routeIs('pengiriman.index') => route('pengiriman.index', [], false),
        request()->routeIs('operasi.index') => route('operasi.index', [], false),
        default => route('dashboard', [], false),
    };
@endphp

<div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-zinc-950/35 backdrop-blur-[1px] lg:hidden print:hidden"></div>

<div class="flex min-h-screen">
    {{-- Institutional Pusdalops Command Rail --}}
    <aside id="app-sidebar"
           class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 -translate-x-full flex-col border-r border-zinc-200 bg-white transition-transform duration-200 lg:static lg:translate-x-0 print:hidden">
        {{-- Brand Header --}}
        <div class="border-b border-zinc-200 px-4 py-3.5">
            <div class="flex items-center justify-between">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-[#c2410c] text-white">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3L2.5 19.5h19L12 3z"/>
                            <path d="M12 9.5v4.5"/>
                            <circle cx="12" cy="16.8" r="0.6" fill="currentColor"/>
                        </svg>
                    </span>
                    <div class="leading-tight">
                        <div class="text-[13px] font-bold tracking-tight text-zinc-950">PUSDALOPS BPBD</div>
                        <div class="font-mono text-[10px] font-medium text-zinc-500">LOGISTIK DARURAT BANJIR</div>
                    </div>
                </a>
                <button id="sidebar-close-btn" type="button" class="rounded-md p-1 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-800 lg:hidden">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
        </div>

        {{-- Interactive Active Operation Switcher Dropdown --}}
        <div data-async-region="sidebar-operasi" class="relative border-b border-zinc-200 p-3" data-dropdown>
            @if ($navOperasi)
                <button type="button" data-dropdown-trigger aria-expanded="false"
                        class="group w-full rounded-lg border px-3 py-2.5 text-left transition {{ $navIsArsip ? 'border-zinc-200 bg-zinc-100/90 hover:bg-zinc-200/60' : 'border-zinc-200 bg-zinc-50/80 hover:border-zinc-300 hover:bg-zinc-100/70' }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1 font-mono text-[9px] font-bold tracking-wider uppercase {{ $navIsArsip ? 'text-zinc-500' : 'text-zinc-400' }}">
                            @if ($navIsArsip)
                                <i data-lucide="archive" class="h-2.5 w-2.5"></i>
                                <span>Arsip Dibuka</span>
                            @else
                                <span>Operasi Dibuka</span>
                            @endif
                        </span>
                        <span class="inline-flex items-center gap-1 font-mono text-[10px] font-bold {{ $navOperasi->status === 'aktif' ? 'text-red-700' : ($navOperasi->status === 'siaga' ? 'text-amber-700' : 'text-zinc-500') }}">
                            @if (! $navIsArsip)
                                <span class="h-1.5 w-1.5 rounded-full {{ $navOperasi->status === 'aktif' ? 'bg-red-600' : 'bg-amber-500' }}"></span>
                            @endif
                            {{ $navOperasi->kode }}
                        </span>
                    </div>
                    <div class="mt-1 flex items-start justify-between gap-2">
                        <span class="line-clamp-2 text-xs leading-snug font-bold {{ $navIsArsip ? 'text-zinc-700' : 'text-zinc-950' }}">
                            {{ $navOperasi->nama }}
                        </span>
                        <i data-lucide="chevrons-up-down" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-zinc-400 transition group-hover:text-zinc-800"></i>
                    </div>
                    <div class="mt-1.5 flex items-center gap-2 font-mono text-[10px] text-zinc-500 tabular-nums">
                        <span>{{ $navPoskoCount }} posko</span>
                        @if ($navArmadaJalan > 0)
                            <span class="text-zinc-300">·</span>
                            <span class="font-semibold text-[#c2410c]">{{ $navArmadaJalan }} armada jalan</span>
                        @elseif ($navIsArsip)
                            <span class="text-zinc-300">·</span>
                            <span>Selesai</span>
                        @endif
                    </div>
                </button>

                {{-- Operation Switcher Floating Menu (Clearly Split: Berjalan vs Arsip) --}}
                <div data-dropdown-menu
                     class="hidden absolute right-3 left-3 z-50 mt-1.5 overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xl shadow-zinc-950/10">
                    <div class="max-h-72 overflow-y-auto">
                        {{-- Section 1: Running Operations --}}
                        @if ($navOperasisBerjalan->isNotEmpty())
                            <div class="border-b border-zinc-100 bg-zinc-50/80 px-3 py-1.5 font-mono text-[9px] font-bold tracking-wider text-zinc-500 uppercase">
                                Operasi Berjalan ({{ $navOperasisBerjalan->count() }})
                            </div>
                            <div class="divide-y divide-zinc-100 p-1">
                                @foreach ($navOperasisBerjalan as $opItem)
                                    @php $isCurrent = $navOperasi->id === $opItem->id; @endphp
                                    <form action="{{ route('operasi.switch', $opItem) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="redirect_to" value="{{ $switchRedirectPath }}">
                                        <button type="submit"
                                                class="flex w-full items-start justify-between gap-2 rounded-lg px-2.5 py-2 text-left transition {{ $isCurrent ? 'bg-orange-50/90' : 'hover:bg-zinc-50' }}">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5 font-mono text-[10px]">
                                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $opItem->status === 'aktif' ? 'bg-red-600' : 'bg-amber-500' }}"></span>
                                                    <span class="font-bold {{ $isCurrent ? 'text-[#9a3412]' : 'text-zinc-600' }}">{{ $opItem->kode }}</span>
                                                    <span class="text-zinc-400">· {{ $opItem->alternatifs_count }} posko</span>
                                                </div>
                                                <div class="mt-0.5 line-clamp-2 text-xs leading-snug {{ $isCurrent ? 'font-bold text-zinc-950' : 'font-medium text-zinc-700' }}">
                                                    {{ $opItem->nama }}
                                                </div>
                                            </div>
                                            @if ($isCurrent)
                                                <i data-lucide="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#c2410c]"></i>
                                            @endif
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        @endif

                        {{-- Section 2: Archived Operations --}}
                        @if ($navOperasisArsip->isNotEmpty())
                            <div class="border-y border-zinc-100 bg-zinc-50/80 px-3 py-1.5 font-mono text-[9px] font-bold tracking-wider text-zinc-400 uppercase">
                                Arsip / Selesai ({{ $navOperasisArsip->count() }})
                            </div>
                            <div class="divide-y divide-zinc-100 bg-zinc-50/30 p-1">
                                @foreach ($navOperasisArsip as $opItem)
                                    @php $isCurrent = $navOperasi->id === $opItem->id; @endphp
                                    <form action="{{ route('operasi.switch', $opItem) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="redirect_to" value="{{ $switchRedirectPath }}">
                                        <button type="submit"
                                                class="flex w-full items-start justify-between gap-2 rounded-lg px-2.5 py-2 text-left transition {{ $isCurrent ? 'bg-zinc-200/70' : 'hover:bg-zinc-100/70' }}">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5 font-mono text-[10px] text-zinc-400">
                                                    <i data-lucide="archive" class="h-3 w-3 shrink-0"></i>
                                                    <span class="font-bold {{ $isCurrent ? 'text-zinc-800' : 'text-zinc-500' }}">{{ $opItem->kode }}</span>
                                                    <span>· {{ $opItem->alternatifs_count }} posko</span>
                                                </div>
                                                <div class="mt-0.5 line-clamp-2 text-xs leading-snug {{ $isCurrent ? 'font-bold text-zinc-800' : 'font-medium text-zinc-500' }}">
                                                    {{ $opItem->nama }}
                                                </div>
                                            </div>
                                            @if ($isCurrent)
                                                <i data-lucide="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-zinc-700"></i>
                                            @endif
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="border-t border-zinc-100 bg-zinc-50/70 p-1.5">
                        <a href="{{ route('operasi.create') }}"
                           class="flex items-center gap-2 rounded-md px-2.5 py-1.5 text-xs font-semibold text-[#c2410c] hover:bg-orange-50">
                            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                            <span>Buka Operasi Baru</span>
                        </a>
                        <a href="{{ route('operasi.index', ['tab' => 'berjalan']) }}"
                           class="flex items-center gap-2 rounded-md px-2.5 py-1.5 text-xs font-medium text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950">
                            <i data-lucide="folder-kanban" class="h-3.5 w-3.5"></i>
                            <span>Kelola Operasi &amp; Arsip</span>
                        </a>
                    </div>
                </div>
            @else
                <a href="{{ route('operasi.create') }}"
                   class="flex items-center justify-center gap-1.5 rounded-lg bg-[#c2410c] px-3 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
                    <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                    <span>Buka Operasi Pertama</span>
                </a>
            @endif
        </div>

        {{-- Scoped Operational Navigation --}}
        <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
            {{-- Primary Daily Operations (Inside Active Operation) --}}
            <div>
                <div class="mb-1.5 px-2.5 font-mono text-[10px] font-semibold tracking-wider text-zinc-400 uppercase">
                    Tanggap Darurat
                </div>
                <div class="space-y-0.5">
                    @php
                        $navLinkCls = static fn (bool $active): string => $active
                            ? 'bg-zinc-900 font-semibold text-white'
                            : 'font-medium text-zinc-700 hover:bg-zinc-100 hover:text-zinc-950';
                        $navIconCls = static fn (bool $active): string => $active ? 'text-white' : 'text-zinc-400';
                    @endphp

                    <a href="{{ route('dashboard') }}"
                       class="flex items-center justify-between rounded-lg px-2.5 py-2 text-[13px] transition {{ $navLinkCls(request()->routeIs('dashboard')) }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="layout-dashboard" class="h-4 w-4 {{ $navIconCls(request()->routeIs('dashboard')) }}"></i>
                            <span>Dashboard Operasi</span>
                        </span>
                    </a>

                    <a href="{{ route('posko.index') }}"
                       class="flex items-center justify-between rounded-lg px-2.5 py-2 text-[13px] transition {{ $navLinkCls(request()->routeIs('posko.*')) }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="map-pin" class="h-4 w-4 {{ $navIconCls(request()->routeIs('posko.*')) }}"></i>
                            <span>Posko &amp; Kaji Cepat</span>
                        </span>
                        <span data-async-region="sidebar-posko-count" class="font-mono text-[11px] tabular-nums {{ request()->routeIs('posko.*') ? 'text-zinc-300' : 'text-zinc-400' }}">{{ $navPoskoCount }}</span>
                    </a>

                    <a href="{{ route('aras.index') }}"
                       class="flex items-center justify-between rounded-lg px-2.5 py-2 text-[13px] transition {{ $navLinkCls(request()->routeIs('aras.*')) }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="bar-chart-3" class="h-4 w-4 {{ $navIconCls(request()->routeIs('aras.*')) }}"></i>
                            <span>Prioritas Distribusi</span>
                        </span>
                    </a>

                    <a href="{{ route('pengiriman.index') }}"
                       class="flex items-center justify-between rounded-lg px-2.5 py-2 text-[13px] transition {{ $navLinkCls(request()->routeIs('pengiriman.*')) }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="truck" class="h-4 w-4 {{ $navIconCls(request()->routeIs('pengiriman.*')) }}"></i>
                            <span>Pengiriman &amp; Armada</span>
                        </span>
                        <span data-async-region="sidebar-armada-count">
                            @if ($navArmadaJalan > 0)
                                <span class="font-mono text-[11px] font-bold tabular-nums {{ request()->routeIs('pengiriman.*') ? 'text-amber-300' : 'text-[#c2410c]' }}">{{ $navArmadaJalan }}</span>
                            @endif
                        </span>
                    </a>
                </div>
            </div>

            {{-- Secondary Operations Management & Collapsible SOP Dropdown --}}
            <div class="space-y-1 border-t border-zinc-100 pt-4">
                <a href="{{ route('operasi.index') }}"
                   class="flex items-center justify-between rounded-lg px-2.5 py-2 text-[13px] transition {{ $navLinkCls(request()->routeIs('operasi.*')) }}">
                    <span class="flex items-center gap-2.5">
                        <i data-lucide="folder-kanban" class="h-4 w-4 {{ $navIconCls(request()->routeIs('operasi.*')) }}"></i>
                        <span>Operasi Bencana</span>
                    </span>
                    <span class="font-mono text-[11px] tabular-nums {{ request()->routeIs('operasi.*') ? 'text-zinc-300' : 'text-zinc-400' }}">{{ $navOperasis->count() }}</span>
                </a>

                {{-- Collapsible SOP Accordion Dropdown --}}
                <div data-sidebar-accordion="sop" data-force-open="{{ $isSopRoute ? '1' : '0' }}">
                    <button type="button" data-accordion-trigger aria-expanded="{{ $isSopRoute ? 'true' : 'false' }}"
                            class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-[13px] transition {{ $isSopRoute ? 'font-semibold text-zinc-950' : 'font-medium text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950' }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="sliders-horizontal" class="h-4 w-4 {{ $isSopRoute ? 'text-[#c2410c]' : 'text-zinc-400' }}"></i>
                            <span>Standar SOP</span>
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="inline-flex items-center gap-1 font-mono text-[10px] font-semibold tabular-nums {{ $navAhpSummary['is_consistent'] ? 'text-emerald-700' : 'text-red-600' }}"
                                  title="Consistency Ratio AHP">
                                <span class="h-1.5 w-1.5 rounded-full {{ $navAhpSummary['is_consistent'] ? 'bg-emerald-600' : 'bg-red-600' }}"></span>
                                {{ number_format($navAhpSummary['cr'] * 100, 1, ',', '.') }}%
                            </span>
                            <i data-lucide="chevron-down" data-accordion-chevron class="h-3.5 w-3.5 text-zinc-400 transition-transform duration-150 {{ $isSopRoute ? 'rotate-180' : '' }}"></i>
                        </span>
                    </button>

                    <div data-accordion-panel class="{{ $isSopRoute ? '' : 'hidden' }} mt-1 ml-4 space-y-0.5 border-l border-zinc-200 pl-2.5">
                        <a href="{{ route('kriteria.index') }}"
                           class="flex items-center justify-between rounded-md px-2.5 py-1.5 text-xs transition {{ $navLinkCls(request()->routeIs('kriteria.*')) }}">
                            <span>Kriteria Penilaian</span>
                            <span class="font-mono text-[10px] tabular-nums {{ request()->routeIs('kriteria.*') ? 'text-zinc-300' : 'text-zinc-400' }}">{{ $navKriteriaCount }}</span>
                        </a>
                        <a href="{{ route('ahp.index') }}"
                           class="flex items-center justify-between rounded-md px-2.5 py-1.5 text-xs transition {{ $navLinkCls(request()->routeIs('ahp.*')) }}">
                            <span>Pembobotan AHP</span>
                            <span class="font-mono text-[10px] tabular-nums {{ request()->routeIs('ahp.*') ? 'text-emerald-300' : ($navAhpSummary['is_consistent'] ? 'text-emerald-700' : 'text-red-600') }}">
                                {{ number_format($navAhpSummary['cr'] * 100, 1, ',', '.') }}%
                            </span>
                        </a>
                        <a href="{{ route('sub-kriteria.index') }}"
                           class="flex items-center justify-between rounded-md px-2.5 py-1.5 text-xs transition {{ $navLinkCls(request()->routeIs('sub-kriteria.*')) }}">
                            <span>Skala Konversi 1–5</span>
                        </a>
                        <a href="{{ route('kloter.index') }}"
                           class="flex items-center justify-between rounded-md px-2.5 py-1.5 text-xs transition {{ $navLinkCls(request()->routeIs('kloter.*')) }}">
                            <span>Kloter &amp; Profil Gudang</span>
                        </a>
                    </div>
                </div>
            </div>
        </nav>

        {{-- Institutional Footer --}}
        <div class="border-t border-zinc-200 px-4 py-3 text-[11px] text-zinc-500">
            <div class="truncate font-semibold text-zinc-800" title="{{ $navInstansi }}">{{ $navInstansi }}</div>
            <div class="mt-0.5 flex items-center gap-1.5 font-mono text-[10px] text-zinc-400">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                <span>Pusdalops-PB · Siaga 24 Jam</span>
            </div>
        </div>
    </aside>

    {{-- Content Column --}}
    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Crisp Uncluttered Topbar (Zero Overflow / Zero Redundancy) --}}
        <header class="sticky top-0 z-20 flex items-center justify-between gap-4 border-b border-zinc-200 bg-white/95 px-4 py-3 backdrop-blur-xs sm:px-6 lg:px-8 print:hidden">
            <div id="async-progress-bar" class="pointer-events-none absolute right-0 bottom-0 left-0 h-0.5 origin-left scale-x-0 bg-[#c2410c] opacity-0 transition-all duration-200"></div>
            <div class="flex min-w-0 items-center gap-3">
                <button id="sidebar-open-btn" type="button" class="shrink-0 rounded-md border border-zinc-200 p-1.5 text-zinc-600 hover:bg-zinc-100 lg:hidden">
                    <i data-lucide="menu" class="h-4 w-4"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="truncate text-[15px] font-bold tracking-tight text-zinc-950 sm:text-base">@yield('page_title', 'Dashboard Operasi')</h1>
                    @hasSection('page_subtitle')
                        <p data-async-region="page-subtitle" class="truncate text-xs text-zinc-500">@yield('page_subtitle')</p>
                    @endif
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-3 text-xs">
                @if ($navOperasi)
                    <a href="{{ route('operasi.index') }}" class="font-mono font-bold text-zinc-700 hover:text-[#c2410c] lg:hidden">
                        {{ $navOperasi->kode }}
                    </a>
                @endif
                <a href="{{ route('ahp.index') }}"
                   class="inline-flex items-center gap-1.5 font-semibold transition hover:opacity-80 {{ $navAhpSummary['is_consistent'] ? 'text-emerald-700' : 'text-red-700' }}"
                   title="Konsistensi Bobot AHP (Batas maksimal 10%)">
                    <span class="h-2 w-2 rounded-full {{ $navAhpSummary['is_consistent'] ? 'bg-emerald-600' : 'bg-red-600' }}"></span>
                    <span class="font-mono tabular-nums">CR {{ number_format($navAhpSummary['cr'] * 100, 2, ',', '.') }}%</span>
                </a>
            </div>
        </header>

        {{-- Main Workspace --}}
        <main class="mx-auto w-full max-w-[1380px] flex-1 px-4 py-6 sm:px-6 lg:px-8 print:p-0">
            {{-- Subtle Archive Context Strip when Viewing a Closed/Archived Operation --}}
            @if ($navIsArsip && ! request()->routeIs('operasi.*', 'kriteria.*', 'ahp.*', 'sub-kriteria.*', 'kloter.*'))
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-zinc-200/70 px-4 py-2.5 text-xs text-zinc-700 print:hidden">
                    <div class="flex items-center gap-2">
                        <i data-lucide="archive" class="h-4 w-4 shrink-0 text-zinc-500"></i>
                        <span>
                            Sedang melihat <strong>Arsip Operasi {{ $navOperasi->kode }}</strong>
                            @if ($navOperasi->tanggal_selesai)
                                (ditutup {{ $navOperasi->tanggal_selesai->format('d/m/Y') }})
                            @endif
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($navOperasisBerjalan->isNotEmpty())
                            @php $latestRunning = $navOperasisBerjalan->first(); @endphp
                            <form action="{{ route('operasi.switch', $latestRunning) }}" method="POST">
                                @csrf
                                <input type="hidden" name="redirect_to" value="{{ $switchRedirectPath }}">
                                <button type="submit" class="font-semibold text-zinc-950 hover:text-[#c2410c]">
                                    Kembali ke {{ $latestRunning->kode }} →
                                </button>
                            </form>
                        @endif
                        <form action="{{ route('operasi.reopen', $navOperasi) }}" method="POST"
                              onsubmit="return confirm('Aktifkan kembali operasi {{ $navOperasi->kode }} dari arsip?')">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="font-semibold text-emerald-700 hover:underline">
                                Aktifkan Kembali
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

{{-- Pure Solid Block Toast Notifications (Top-Right Corner, Zero Border, Zero Side Strip) --}}
@if (session('success') || session('warning') || $errors->any())
    <div id="toast-stack" aria-live="polite"
         class="pointer-events-none fixed top-4 right-4 z-50 flex w-[calc(100vw-2rem)] max-w-sm flex-col gap-2.5 print:hidden">
        @if (session('success'))
            <div data-toast data-toast-duration="5500" role="status"
                 class="toast-enter pointer-events-auto relative overflow-hidden bg-emerald-700 text-white shadow-2xl shadow-zinc-950/20">
                <div class="flex items-start justify-between gap-3 px-4 py-3.5">
                    <div class="min-w-0">
                        <div class="font-mono text-[10px] font-bold tracking-widest text-emerald-200 uppercase">Berhasil</div>
                        <div class="mt-1 text-xs leading-relaxed text-white">{{ session('success') }}</div>
                    </div>
                    <button type="button" data-toast-close aria-label="Tutup notifikasi"
                            class="shrink-0 p-0.5 text-emerald-200 transition hover:text-white">
                        <i data-lucide="x" class="h-3.5 w-3.5"></i>
                    </button>
                </div>
                <div data-toast-bar class="absolute right-0 bottom-0 left-0 h-0.5 origin-left bg-white/40"></div>
            </div>
        @endif

        @if (session('warning'))
            <div data-toast data-toast-duration="7000" role="status"
                 class="toast-enter pointer-events-auto relative overflow-hidden bg-amber-600 text-white shadow-2xl shadow-zinc-950/20">
                <div class="flex items-start justify-between gap-3 px-4 py-3.5">
                    <div class="min-w-0">
                        <div class="font-mono text-[10px] font-bold tracking-widest text-amber-100 uppercase">Perhatian</div>
                        <div class="mt-1 text-xs leading-relaxed text-white">{{ session('warning') }}</div>
                    </div>
                    <button type="button" data-toast-close aria-label="Tutup notifikasi"
                            class="shrink-0 p-0.5 text-amber-100 transition hover:text-white">
                        <i data-lucide="x" class="h-3.5 w-3.5"></i>
                    </button>
                </div>
                <div data-toast-bar class="absolute right-0 bottom-0 left-0 h-0.5 origin-left bg-white/40"></div>
            </div>
        @endif

        @if ($errors->any())
            <div data-toast data-toast-duration="0" role="alert"
                 class="toast-enter pointer-events-auto relative overflow-hidden bg-red-700 text-white shadow-2xl shadow-zinc-950/20">
                <div class="flex items-start justify-between gap-3 px-4 py-3.5">
                    <div class="min-w-0">
                        <div class="font-mono text-[10px] font-bold tracking-widest text-red-200 uppercase">Perlu Perbaikan</div>
                        <ul class="mt-1 space-y-1 text-xs leading-relaxed text-white">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" data-toast-close aria-label="Tutup notifikasi"
                            class="shrink-0 p-0.5 text-red-200 transition hover:text-white">
                        <i data-lucide="x" class="h-3.5 w-3.5"></i>
                    </button>
                </div>
            </div>
        @endif
    </div>
@endif

@stack('scripts')
</body>
</html>
