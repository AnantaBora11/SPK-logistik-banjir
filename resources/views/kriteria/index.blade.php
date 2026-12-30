@extends('layouts.app')

@section('title', 'Kriteria Penilaian')
@section('page_title', 'Master Kriteria Penilaian (SOP)')
@section('page_subtitle', 'Kelola 2–15 kriteria aktif — matriks AHP, nilai RI Saaty, dan skala 1–5 otomatis menyesuaikan')

@section('content')
{{-- Single Focused Toolbar --}}
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-x-3.5 gap-y-1 text-xs text-zinc-500">
        <span>Aktif <strong class="font-mono text-zinc-950 tabular-nums">{{ $ahp['n'] }}/15</strong></span>
        <span class="text-zinc-300">·</span>
        <span>Matriks AHP <strong class="font-mono text-zinc-950 tabular-nums">{{ $ahp['n'] }}×{{ $ahp['n'] }}</strong></span>
        <span class="text-zinc-300">·</span>
        <span>RI Saaty <strong class="font-mono text-zinc-950 tabular-nums">{{ number_format($ahp['ri'], 2, ',', '.') }}</strong></span>
        <span class="text-zinc-300">·</span>
        <span>Total EVN <strong class="font-mono text-emerald-700 tabular-nums">{{ number_format($totalBobotEvn * 100, 2, ',', '.') }}%</strong></span>
    </div>

    <div class="flex items-center gap-2">
        <a href="{{ route('kriteria.create') }}"
           class="inline-flex items-center gap-1.5 rounded-lg bg-[#c2410c] px-4 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            <span>Tambah Kriteria</span>
        </a>

        <div class="relative" data-dropdown>
            <button type="button" data-dropdown-trigger aria-label="Opsi kriteria"
                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-500 hover:bg-zinc-100 hover:text-zinc-950">
                <i data-lucide="more-horizontal" class="h-4 w-4"></i>
            </button>
            <div data-dropdown-menu
                 class="hidden absolute right-0 z-30 mt-1.5 w-52 overflow-hidden rounded-xl border border-zinc-200 bg-white p-1 shadow-xl shadow-zinc-950/10">
                <a href="{{ route('ahp.index') }}"
                   class="flex items-center justify-between rounded-lg px-3 py-2 text-xs font-semibold text-zinc-800 hover:bg-zinc-50">
                    <span>Lanjut ke Pembobotan AHP</span>
                    <span class="text-zinc-400">→</span>
                </a>
                <div class="my-1 border-t border-zinc-100"></div>
                <form action="{{ route('kriteria.reset') }}" method="POST"
                      onsubmit="return confirm('Reset kriteria ke standar 4 kriteria (C1–C4) BPBD termasuk Matriks AHP & Skala 1–5?')">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold text-red-600 hover:bg-red-50">
                        <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i>
                        <span>Reset Standar C1–C4</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Primary Focused Criteria Table --}}
<div class="surface overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-zinc-100 text-xs">
            <thead class="bg-zinc-50/70 text-left font-mono text-[10px] font-semibold tracking-wider text-zinc-400 uppercase">
                <tr>
                    <th class="px-5 py-3">Kriteria &amp; Acuan</th>
                    <th class="px-4 py-3">Arah &amp; Satuan</th>
                    <th class="min-w-44 px-4 py-3">Bobot EVN</th>
                    <th class="px-4 py-3 text-center">Skala 1–5</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 bg-white">
                @forelse ($kriterias as $k)
                    @php $evnPct = $k->bobot_evn * 100; @endphp
                    <tr class="{{ $k->is_active ? 'hover:bg-zinc-50/70' : 'bg-zinc-50/50 opacity-50' }}">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-bold text-[#c2410c]">{{ $k->kode }}</span>
                                <span class="text-[13px] font-bold text-zinc-950">{{ $k->nama }}</span>
                            </div>
                            @if ($k->deskripsi)
                                <p class="mt-0.5 max-w-md text-[11px] leading-relaxed text-zinc-500">{{ $k->deskripsi }}</p>
                            @endif
                            @if ($k->regulasi_acuan)
                                <div class="mt-0.5 font-mono text-[10px] text-zinc-400">{{ $k->regulasi_acuan }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-mono text-[11px] font-bold {{ $k->sifat === 'benefit' ? 'text-emerald-700' : 'text-orange-700' }}">
                                {{ $k->sifat === 'benefit' ? '↑ Benefit (Max)' : '↓ Cost (Min)' }}
                            </div>
                            <div class="mt-0.5 text-[11px] text-zinc-400">{{ $k->satuan }}</div>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="flex items-baseline justify-between font-mono tabular-nums">
                                <span class="text-xs font-bold text-zinc-950">{{ number_format($evnPct, 2, ',', '.') }}%</span>
                                <span class="text-[10px] text-zinc-400">{{ number_format($k->bobot_evn, 4, ',', '.') }}</span>
                            </div>
                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-zinc-100">
                                <div class="h-full rounded-full {{ $k->is_active ? 'bg-zinc-900' : 'bg-zinc-300' }}"
                                     style="width: {{ min(100, $evnPct) }}%"></div>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-center">
                            <a href="{{ route('sub-kriteria.bulk-edit', $k) }}" class="group inline-flex flex-col items-center gap-1" title="Atur Skala 1–5">
                                <div class="flex items-center gap-1">
                                    @for ($dot = 1; $dot <= 5; $dot++)
                                        <span class="h-2 w-3.5 rounded-xs {{ $dot <= $k->sub_kriterias_count ? 'bg-emerald-600 group-hover:bg-[#c2410c]' : 'bg-red-200' }}"></span>
                                    @endfor
                                </div>
                                <span class="font-mono text-[10px] font-semibold tabular-nums {{ $k->sub_kriterias_count >= 5 ? 'text-zinc-500' : 'text-red-600' }}">
                                    {{ $k->sub_kriterias_count }}/5
                                </span>
                            </a>
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="inline-flex items-center gap-1.5 font-mono text-[10px] font-bold {{ $k->is_active ? 'text-emerald-700' : 'text-zinc-400' }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $k->is_active ? 'bg-emerald-600' : 'bg-zinc-400' }}"></span>
                                {{ $k->is_active ? 'AKTIF' : 'OFF' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('sub-kriteria.bulk-edit', $k) }}"
                                   class="text-xs font-semibold text-zinc-700 hover:text-[#c2410c]">
                                    Atur Skala
                                </a>
                                <div class="relative" data-dropdown>
                                    <button type="button" data-dropdown-trigger aria-label="Opsi {{ $k->kode }}"
                                            class="flex h-7 w-7 items-center justify-center rounded-md text-zinc-400 hover:bg-zinc-100 hover:text-zinc-900">
                                        <i data-lucide="more-horizontal" class="h-4 w-4"></i>
                                    </button>
                                    <div data-dropdown-menu
                                         class="hidden absolute right-0 z-30 mt-1 w-44 overflow-hidden rounded-xl border border-zinc-200 bg-white p-1 text-left shadow-xl shadow-zinc-950/10">
                                        <a href="{{ route('kriteria.edit', $k) }}"
                                           class="block rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-700 hover:bg-zinc-50 hover:text-zinc-950">
                                            Edit Kriteria
                                        </a>
                                        <form action="{{ route('kriteria.toggle', $k) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="w-full rounded-lg px-3 py-1.5 text-left text-xs text-zinc-700 hover:bg-zinc-50">
                                                {{ $k->is_active ? 'Nonaktifkan' : 'Aktifkan Kembali' }}
                                            </button>
                                        </form>
                                        <div class="my-1 border-t border-zinc-100"></div>
                                        <form action="{{ route('kriteria.destroy', $k) }}" method="POST"
                                              onsubmit="return confirm('Hapus kriteria {{ $k->kode }} ({{ $k->nama }}) beserta skala dan pasangan AHP-nya?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="w-full rounded-lg px-3 py-1.5 text-left text-xs font-semibold text-red-600 hover:bg-red-50">
                                                Hapus Kriteria
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-zinc-400">
                            Belum ada kriteria. Klik <strong>Tambah Kriteria</strong>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
