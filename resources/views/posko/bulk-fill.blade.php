@extends('layouts.app')

@section('title', 'Isi Massal ' . $kriteria->kode)
@section('page_title', 'Isi Massal Nilai ' . $kriteria->kode . ' (' . $kriteria->nama . ')')
@section('page_subtitle', 'Lengkapi atau ubah nilai satu kriteria untuk seluruh posko dalam 1 tabel — ideal setelah menambah kriteria baru')

@section('content')
<div class="mx-auto max-w-4xl">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('posko.index', $operasi ? ['operasi_id' => $operasi->id] : []) }}" class="text-xs font-semibold text-zinc-600 hover:text-zinc-950">← Kembali ke Posko &amp; Kaji Cepat</a>
        <span class="font-mono text-xs text-zinc-500">Operasi: <strong class="text-zinc-900">{{ $operasi?->kode ?? 'Semua' }}</strong>{{ $operasi ? ' · ' . $operasi->nama : '' }}</span>
    </div>

    {{-- Reference Spectrum for this Criterion --}}
    <div class="surface mb-5 p-4">
        <x-scale-spectrum :kriteria="$kriteria" compact />
    </div>

    <div class="surface overflow-hidden">
        <form action="{{ route('posko.bulk-fill.store', $kriteria) }}" method="POST">
            @csrf
            @method('PUT')
            @if ($operasi)
                <input type="hidden" name="operasi_id" value="{{ $operasi->id }}">
            @endif

            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 bg-zinc-50 px-4 py-3">
                <div class="text-xs font-semibold text-zinc-700">Daftar Lokasi ({{ $alternatifs->count() }} baris)</div>
                <div class="flex items-center gap-2 text-xs">
                    <label for="bulk-fill-all" class="text-[11px] text-zinc-500">Isi cepat semua yg kosong:</label>
                    <input type="number" step="0.01" id="bulk-fill-all" placeholder="Angka..." class="w-24 rounded border border-zinc-300 bg-white px-2 py-1 font-mono text-xs">
                    <button type="button" onclick="(function(){const v=document.getElementById('bulk-fill-all').value;if(v==='')return;document.querySelectorAll('[data-bulk-val]').forEach(el=>{if(el.value==='')el.value=v;});})()"
                            class="rounded bg-zinc-900 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-zinc-800">Terapkan</button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-100 text-xs">
                    <thead class="bg-white text-left font-mono text-[10px] font-semibold text-zinc-400 uppercase">
                        <tr>
                            <th class="px-4 py-2.5">Kode</th>
                            <th class="px-4 py-2.5">Kelurahan / Posko</th>
                            <th class="px-4 py-2.5">Wilayah</th>
                            <th class="px-4 py-2.5 text-right">Nilai {{ $kriteria->kode }} ({{ $kriteria->satuan }})</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 bg-white">
                        @foreach ($alternatifs as $alt)
                            @php $cur = $alt->nilais->first()?->nilai_mentah; @endphp
                            <tr class="hover:bg-zinc-50/70">
                                <td class="px-4 py-2 font-mono font-bold text-zinc-900">{{ $alt->kode }}</td>
                                <td class="px-4 py-2 font-semibold text-zinc-800">{{ $alt->nama }}</td>
                                <td class="px-4 py-2 text-zinc-500">{{ collect([$alt->kecamatan, $alt->kota_kabupaten])->filter()->join(', ') ?: '—' }}</td>
                                <td class="px-4 py-2 text-right">
                                    <input type="number" step="0.01" min="0"
                                           name="values[{{ $alt->id }}]"
                                           data-bulk-val
                                           value="{{ $cur !== null ? rtrim(rtrim(number_format((float) $cur, 4, '.', ''), '0'), '.') : '' }}"
                                           placeholder="Isi {{ $kriteria->satuan }}..."
                                           class="w-36 rounded-md border {{ $cur === null ? 'border-amber-400 bg-amber-50/40' : 'border-zinc-300 bg-white' }} px-2.5 py-1.5 text-right font-mono text-xs font-bold tabular-nums focus:border-zinc-900 focus:outline-none">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-zinc-200 bg-zinc-50 px-5 py-3.5">
                <a href="{{ route('posko.index', $operasi ? ['operasi_id' => $operasi->id] : []) }}" class="rounded-lg border border-zinc-200 bg-white px-4 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-100">Batal</a>
                <button type="submit" class="rounded-lg bg-[#c2410c] px-5 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
                    Simpan Semua Nilai {{ $kriteria->kode }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
