@props([
    'cr' => 0.0,
    'crLimit' => 0.10,
    'isConsistent' => true,
    'lambdaMax' => 0.0,
    'ci' => 0.0,
    'ri' => 0.90,
    'n' => 4,
    'live' => false,
])

@php
    $crPct = $cr * 100;
    $limitPct = $crLimit * 100;
    $maxAxis = max(20.0, $limitPct * 2);
    $pinPos = min(100, max(0, ($crPct / $maxAxis) * 100));
    $limitPos = min(100, max(0, ($limitPct / $maxAxis) * 100));
@endphp

<div @if ($live) id="live-cr-card" @endif class="rounded-xl border {{ $isConsistent ? 'border-zinc-200 bg-white' : 'border-red-300 bg-red-50/40' }} p-5">
    <div class="flex items-start justify-between gap-2">
        <div>
            <div class="text-xs font-bold text-zinc-900">Konsistensi Bobot AHP (CR)</div>
            <div class="mt-1 flex items-baseline gap-2">
                <span @if ($live) id="live-cr-pct" @endif class="font-mono text-2xl font-bold tabular-nums {{ $isConsistent ? 'text-zinc-950' : 'text-red-700' }}">
                    {{ number_format($crPct, 2, ',', '.') }}%
                </span>
                <span @if ($live) id="live-cr-val" @endif class="font-mono text-xs text-zinc-400 tabular-nums">
                    CR = {{ number_format($cr, 4, ',', '.') }}
                </span>
            </div>
        </div>
        <span @if ($live) id="live-cr-badge" @endif class="inline-flex items-center gap-1.5 font-mono text-[11px] font-bold {{ $isConsistent ? 'text-emerald-700' : 'text-red-700' }}">
            <span class="h-2 w-2 rounded-full {{ $isConsistent ? 'bg-emerald-600' : 'bg-red-600' }}"></span>
            {{ $isConsistent ? 'KONSISTEN' : 'TIDAK KONSISTEN' }}
        </span>
    </div>

    {{-- Calibrated Horizontal CR Ruler: 0% -> Batas 10% -> 20%+ --}}
    <div class="mt-4">
        <div class="relative h-7 pt-2">
            <div class="flex h-2.5 w-full overflow-hidden rounded-full bg-zinc-100">
                <div class="h-full bg-emerald-500/85" style="width: {{ $limitPos }}%"></div>
                <div class="h-full bg-red-400/80" style="width: {{ 100 - $limitPos }}%"></div>
            </div>

            <div class="pointer-events-none absolute top-0.5 bottom-0.5 border-l-2 border-dashed border-zinc-800"
                 style="left: {{ $limitPos }}%"></div>

            <div @if ($live) id="live-cr-pin" @endif
                 class="absolute top-0.5 -ml-2 flex flex-col items-center transition-all duration-200"
                 style="left: {{ $pinPos }}%">
                <div class="h-4 w-4 rounded-full border-2 border-white shadow-sm {{ $isConsistent ? 'bg-zinc-950' : 'bg-red-600' }}"></div>
            </div>
        </div>

        <div class="mt-1 flex items-center justify-between font-mono text-[10px] text-zinc-400 tabular-nums">
            <span>0% Ideal</span>
            <span class="font-semibold text-zinc-700">Batas {{ number_format($limitPct, 0) }}%</span>
            <span>≥ {{ number_format($maxAxis, 0) }}%</span>
        </div>
    </div>

    {{-- Clean Minimal Telemetry Strip --}}
    <div class="mt-4 flex items-center justify-between border-t border-zinc-100 pt-3 text-xs">
        <div>
            <span class="text-zinc-400">λ_maks</span>
            <strong @if ($live) id="live-lambda-max" @endif class="ml-1 font-mono text-zinc-900 tabular-nums">{{ number_format($lambdaMax, 4, ',', '.') }}</strong>
        </div>
        <div>
            <span class="text-zinc-400">CI</span>
            <strong @if ($live) id="live-ci" @endif class="ml-1 font-mono text-zinc-900 tabular-nums">{{ number_format($ci, 4, ',', '.') }}</strong>
        </div>
        <div>
            <span class="text-zinc-400">RI (n={{ $n }})</span>
            <strong class="ml-1 font-mono text-zinc-900 tabular-nums">{{ number_format($ri, 2, ',', '.') }}</strong>
        </div>
    </div>

    <p @if ($live) id="live-cr-note" @endif class="mt-2.5 text-[11px] leading-relaxed {{ $isConsistent ? 'text-zinc-500' : 'font-medium text-red-700' }}">
        @if ($isConsistent)
            Jarum berada di zona aman (≤ {{ number_format($limitPct, 0) }}%). Bobot EVN konsisten dan siap dipakai di ARAS.
        @else
            Jarum melewati batas {{ number_format($limitPct, 0) }}% — revisi perbandingan di Matriks AHP hingga kembali ke zona hijau.
        @endif
    </p>
</div>
