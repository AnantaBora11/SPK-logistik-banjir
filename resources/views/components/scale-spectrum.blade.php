@props([
    'kriteria',
    'compact' => false,
])

@php
    $isBenefit = $kriteria->sifat === 'benefit';
    $spectrum = $isBenefit
        ? [
            1 => ['bar' => 'bg-emerald-500', 'bg' => 'bg-emerald-50/45', 'num' => 'text-emerald-700'],
            2 => ['bar' => 'bg-lime-500', 'bg' => 'bg-lime-50/40', 'num' => 'text-lime-700'],
            3 => ['bar' => 'bg-amber-400', 'bg' => 'bg-amber-50/45', 'num' => 'text-amber-700'],
            4 => ['bar' => 'bg-orange-500', 'bg' => 'bg-orange-50/50', 'num' => 'text-orange-700'],
            5 => ['bar' => 'bg-red-600', 'bg' => 'bg-red-50/60', 'num' => 'text-red-700'],
        ]
        : [
            1 => ['bar' => 'bg-red-600', 'bg' => 'bg-red-50/60', 'num' => 'text-red-700'],
            2 => ['bar' => 'bg-orange-500', 'bg' => 'bg-orange-50/50', 'num' => 'text-orange-700'],
            3 => ['bar' => 'bg-amber-400', 'bg' => 'bg-amber-50/45', 'num' => 'text-amber-700'],
            4 => ['bar' => 'bg-lime-500', 'bg' => 'bg-lime-50/40', 'num' => 'text-lime-700'],
            5 => ['bar' => 'bg-emerald-500', 'bg' => 'bg-emerald-50/45', 'num' => 'text-emerald-700'],
        ];
    $subs = $kriteria->subKriterias->keyBy('nilai_skala');
@endphp

<div>
    <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex items-center gap-2">
            <span class="font-mono text-xs font-bold text-zinc-950">{{ $kriteria->kode }}</span>
            <span class="font-semibold text-zinc-800">{{ $kriteria->nama }}</span>
            <span class="font-mono text-[11px] text-zinc-400">({{ $kriteria->satuan }})</span>
        </div>
        <div class="inline-flex items-center gap-1.5 font-mono text-[10px] font-semibold">
            @if ($isBenefit)
                <span class="text-emerald-700">1 Aman</span>
                <span class="text-zinc-300">──▶</span>
                <span class="text-red-700">5 Darurat (Benefit)</span>
            @else
                <span class="text-red-700">1 Darurat (Cost · 1/X)</span>
                <span class="text-zinc-300">──▶</span>
                <span class="text-emerald-700">5 Aman</span>
            @endif
        </div>
    </div>

    {{-- Continuous 5-Step Segmented Ruler --}}
    <div class="grid grid-cols-2 divide-x divide-zinc-200/70 overflow-hidden rounded-lg border border-zinc-200/80 sm:grid-cols-5">
        @for ($s = 1; $s <= 5; $s++)
            @php
                $sub = $subs->get($s);
                $st = $spectrum[$s];
                $isTopUrgency = ($isBenefit && $s === 5) || (! $isBenefit && $s === 1);
            @endphp
            <div class="{{ $sub ? $st['bg'] : 'bg-red-50/30' }}">
                <div class="h-1.5 w-full {{ $sub ? $st['bar'] : 'bg-zinc-200' }}"></div>
                <div class="{{ $compact ? 'px-2.5 py-2' : 'px-3 py-2.5' }}">
                    <div class="flex items-center justify-between gap-1">
                        <span class="font-mono text-[10px] font-bold {{ $sub ? $st['num'] : 'text-red-600' }}">S{{ $s }}</span>
                        @if ($isTopUrgency)
                            <span class="font-mono text-[9px] font-bold text-red-700">PRIORITAS</span>
                        @endif
                    </div>
                    @if ($sub)
                        <div class="mt-0.5 font-mono text-xs font-bold text-zinc-950 tabular-nums">{{ $sub->rentang_format }}</div>
                        <div class="truncate text-[11px] text-zinc-500" title="{{ $sub->label }}">{{ $sub->label }}</div>
                    @else
                        <div class="mt-1 text-[11px] font-medium text-red-600">Kosong</div>
                    @endif
                </div>
            </div>
        @endfor
    </div>
</div>
