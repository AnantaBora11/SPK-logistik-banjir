@extends('layouts.app')

@section('title', 'Kloter & Profil Gudang')
@section('page_title', 'Klasifikasi Kloter Distribusi & Profil Gudang BNPB')
@section('page_subtitle', 'Atur batas skor ARAS (Ki %) tiap gelombang armada serta konstanta rumus lapangan BNPB')

@section('content')
@php
    $rulerSolid = [
        'rose' => 'bg-red-600 text-white',
        'amber' => 'bg-amber-400 text-zinc-950',
        'emerald' => 'bg-emerald-600 text-white',
        'sky' => 'bg-sky-600 text-white',
        'indigo' => 'bg-indigo-600 text-white',
        'slate' => 'bg-zinc-500 text-white',
    ];
    $dotColor = [
        'rose' => 'bg-red-600',
        'amber' => 'bg-amber-500',
        'emerald' => 'bg-emerald-600',
        'sky' => 'bg-sky-600',
        'indigo' => 'bg-indigo-600',
        'slate' => 'bg-zinc-500',
    ];
    $klotersAktif = $kloters->where('is_active', true)->sortBy('batas_bawah')->values();
    $settingsMap = $pengaturanByGrup->flatten()->pluck('value', 'key');
@endphp

{{-- SECTION 1: CALIBRATED KLOTER RULER + CRUD --}}
<section class="surface mb-6 overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4">
        <div>
            <h2 class="text-sm font-bold text-zinc-950">Klasifikasi Kloter Distribusi (Skor ARAS Ki %)</h2>
            <p class="mt-0.5 text-xs text-zinc-500">Menentukan gelombang pengiriman armada berdasarkan skor kedaruratan akhir.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('kloter.create') }}"
               class="inline-flex items-center gap-1.5 rounded-lg bg-[#c2410c] px-4 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
                <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                <span>Tambah Kloter</span>
            </a>
            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-trigger aria-label="Opsi kloter"
                        class="flex h-8 w-8 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-500 hover:bg-zinc-100 hover:text-zinc-950">
                    <i data-lucide="more-horizontal" class="h-4 w-4"></i>
                </button>
                <div data-dropdown-menu
                     class="hidden absolute right-0 z-30 mt-1.5 w-48 overflow-hidden rounded-xl border border-zinc-200 bg-white p-1 shadow-xl shadow-zinc-950/10">
                    <form action="{{ route('kloter.reset') }}" method="POST"
                          onsubmit="return confirm('Reset Kloter Distribusi ke standar default (≥70%, 35–69,9%, <35%)?')">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold text-red-600 hover:bg-red-50">
                            <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i>
                            <span>Reset Kloter Default</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Calibrated 0-100% Ruler with Async Score Pin Simulator --}}
    @if ($klotersAktif->isNotEmpty())
        <div data-async-region="kloter-ruler" class="border-b border-zinc-100 bg-zinc-50/50 px-5 py-4">
            <div class="relative pt-6">
                @if ($simScore !== null)
                    @php $pinPct = min(100, max(0, $simScore)); @endphp
                    <div class="absolute top-0 -translate-x-1/2" style="left: {{ $pinPct }}%">
                        <div class="rounded bg-zinc-950 px-2 py-0.5 font-mono text-[10px] font-bold whitespace-nowrap text-white">
                            {{ number_format($simScore, 2, ',', '.') }}%
                        </div>
                        <div class="mx-auto h-2 w-0.5 bg-zinc-950"></div>
                    </div>
                @endif

                <div class="flex h-8 w-full overflow-hidden rounded-lg">
                    @foreach ($klotersAktif as $k)
                        @php
                            $upper = $k->batas_atas ?? 100;
                            $width = max(5, min(100, $upper - $k->batas_bawah));
                        @endphp
                        <div class="flex items-center justify-center px-2 font-mono text-[11px] font-bold {{ $rulerSolid[$k->warna] ?? $rulerSolid['slate'] }}"
                             style="width: {{ $width }}%">
                            <span class="truncate">{{ $k->kode }} ({{ $k->rentang_skor }})</span>
                        </div>
                    @endforeach
                </div>

                <div class="mt-1.5 flex justify-between font-mono text-[10px] text-zinc-400 tabular-nums">
                    <span>0%</span>
                    <span>25%</span>
                    <span>50%</span>
                    <span>75%</span>
                    <span>100%</span>
                </div>
            </div>

            <form action="{{ route('kloter.index') }}" method="GET"
                  data-async-form data-async-targets="kloter-ruler"
                  class="mt-3 flex flex-wrap items-center gap-2">
                <label for="sim_ki" class="text-xs font-medium text-zinc-600">Uji skor Ki (%):</label>
                <input type="number" id="sim_ki" name="sim_ki" step="0.01" min="0" max="100"
                       value="{{ $simScore ?? '' }}"
                       placeholder="74.11"
                       class="w-24 rounded-md border border-zinc-200 bg-white px-2.5 py-1 font-mono text-xs font-bold tabular-nums focus:border-zinc-900 focus:outline-none">
                <button type="submit" class="rounded-md bg-zinc-900 px-3 py-1 text-xs font-semibold text-white hover:bg-zinc-800">Tandai</button>
                <div class="flex flex-wrap gap-1.5 font-mono text-[10px]">
                    <a href="{{ route('kloter.index', ['sim_ki' => 93.54]) }}" data-async-link data-async-targets="kloter-ruler"
                       class="rounded-md bg-white px-2 py-1 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950">93,54% Kp. Melayu</a>
                    <a href="{{ route('kloter.index', ['sim_ki' => 62.11]) }}" data-async-link data-async-targets="kloter-ruler"
                       class="rounded-md bg-white px-2 py-1 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950">62,11% Pejaten</a>
                    <a href="{{ route('kloter.index', ['sim_ki' => 21.72]) }}" data-async-link data-async-targets="kloter-ruler"
                       class="rounded-md bg-white px-2 py-1 text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950">21,72% Lagoa</a>
                </div>
            </form>

            @if ($simScore !== null)
                <div class="mt-2 text-xs text-zinc-700">
                    @if ($simKloter)
                        Skor <strong class="font-mono text-zinc-950">{{ number_format($simScore, 2, ',', '.') }}%</strong> →
                        <strong class="text-zinc-950">{{ $simKloter->nama }}</strong> · {{ $simKloter->rekomendasi_aksi }}
                    @else
                        <span class="font-semibold text-red-600">Skor {{ number_format($simScore, 2, ',', '.') }}% belum masuk rentang kloter aktif mana pun.</span>
                    @endif
                </div>
            @endif
        </div>
    @endif

    {{-- Clean Kloter Table --}}
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-zinc-100 text-xs">
            <thead class="bg-zinc-50/70 text-left font-mono text-[10px] font-semibold text-zinc-400 uppercase">
                <tr>
                    <th class="px-5 py-3">Kloter</th>
                    <th class="px-4 py-3">Rentang Skor</th>
                    <th class="px-4 py-3">Instruksi Aksi BPBD</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 bg-white">
                @forelse ($kloters as $kloter)
                    <tr class="hover:bg-zinc-50/70">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full {{ $dotColor[$kloter->warna] ?? $dotColor['slate'] }}"></span>
                                <span class="font-mono font-bold text-zinc-950">{{ $kloter->kode }}</span>
                                <span class="font-semibold text-zinc-700">{{ $kloter->nama }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 font-mono font-bold text-zinc-900 tabular-nums">{{ $kloter->rentang_skor }}</td>
                        <td class="max-w-sm px-4 py-3 text-zinc-600">{{ $kloter->rekomendasi_aksi }}</td>
                        <td class="px-4 py-3 font-mono text-[10px] font-bold {{ $kloter->is_active ? 'text-emerald-700' : 'text-zinc-400' }}">
                            {{ $kloter->is_active ? 'AKTIF' : 'OFF' }}
                        </td>
                        <td class="px-5 py-3 text-right">
                            <div class="inline-flex items-center gap-3">
                                <a href="{{ route('kloter.edit', $kloter) }}" class="font-semibold text-zinc-700 hover:text-[#c2410c]">Edit</a>
                                <form action="{{ route('kloter.destroy', $kloter) }}" method="POST" onsubmit="return confirm('Hapus {{ $kloter->nama }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-semibold text-zinc-400 hover:text-red-600">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-zinc-400">Belum ada kloter distribusi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- SECTION 2: FLAT, BREATHABLE BNPB OPERATIONAL SETTINGS (Zero triple-nested boxes!) --}}
<section id="pengaturan-operasional" class="surface overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4">
        <div>
            <h2 class="text-sm font-bold text-zinc-950">Profil Gudang &amp; Konstanta Rumus Standar BNPB</h2>
            <p class="mt-0.5 text-xs text-zinc-500">Digunakan otomatis pada perhitungan C2, C3, C4, rekomendasi beras 3 hari, dan header cetak SPP.</p>
        </div>
        <form action="{{ route('kloter.pengaturan.reset') }}" method="POST"
              onsubmit="return confirm('Kembalikan pengaturan operasional ke standar BNPB?')">
            @csrf
            <button type="submit" class="text-xs font-semibold text-zinc-400 hover:text-red-600">
                Reset Standar BNPB
            </button>
        </form>
    </div>

    {{-- Quiet Formula Reference Strip --}}
    <div class="grid grid-cols-1 divide-y divide-zinc-100 border-b border-zinc-100 bg-zinc-50/50 font-mono text-[11px] md:grid-cols-3 md:divide-x md:divide-y-0">
        <div class="px-5 py-3">
            <div class="text-[10px] font-semibold text-zinc-400 uppercase">Rumus C2 (Kerusakan %)</div>
            <div class="mt-0.5 font-semibold text-zinc-800">{{ $settingsMap['bobot_rw_kerusakan'] ?? '0.40' }}×RW% + {{ $settingsMap['bobot_tma_kerusakan'] ?? '0.60' }}×(TMA/{{ $settingsMap['batas_tma_maks_cm'] ?? '150' }}cm)</div>
        </div>
        <div class="px-5 py-3">
            <div class="text-[10px] font-semibold text-zinc-400 uppercase">Rumus C3 (Ketahanan Stok)</div>
            <div class="mt-0.5 font-semibold text-zinc-800">(Posko × {{ $settingsMap['stok_awal_per_posko'] ?? '75' }}kg) ÷ (Jiwa × {{ $settingsMap['konsumsi_beras_per_jiwa'] ?? '0.40' }}kg)</div>
        </div>
        <div class="px-5 py-3">
            <div class="text-[10px] font-semibold text-zinc-400 uppercase">Rumus C4 (Waktu Tempuh)</div>
            <div class="mt-0.5 font-semibold text-zinc-800">(Jarak ÷ {{ $settingsMap['kecepatan_truk_banjir'] ?? '28' }} km/jam) × 60 mnt</div>
        </div>
    </div>

    <form action="{{ route('kloter.pengaturan.update') }}" method="POST" class="divide-y divide-zinc-100">
        @csrf
        @method('PUT')

        @php
            $grupLabels = [
                'instansi' => 'Identitas Instansi & Titik Gudang Utama',
                'metode' => 'Konfigurasi Metode AHP & ARAS',
                'operasional' => 'Konstanta Rumus Lapangan (Perka BNPB)',
            ];
        @endphp

        @foreach ($grupLabels as $grupKey => $title)
            @if (isset($pengaturanByGrup[$grupKey]))
                <div class="p-5">
                    <h3 class="mb-4 font-mono text-[10px] font-bold tracking-wider text-zinc-400 uppercase">{{ $title }}</h3>
                    <div class="grid grid-cols-1 gap-x-6 gap-y-4 md:grid-cols-2">
                        @foreach ($pengaturanByGrup[$grupKey] as $setting)
                            <div>
                                <label for="setting-{{ $setting->key }}" class="flex items-center justify-between text-xs font-semibold text-zinc-800">
                                    <span>{{ $setting->label }}</span>
                                    @if ($setting->satuan)
                                        <span class="font-mono text-[10px] font-normal text-zinc-400">{{ $setting->satuan }}</span>
                                    @endif
                                </label>
                                @if ($setting->type === 'number')
                                    <input type="number" step="0.000001" id="setting-{{ $setting->key }}"
                                           name="settings[{{ $setting->key }}]"
                                           value="{{ old("settings.{$setting->key}", $setting->value) }}"
                                           class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 font-mono text-xs font-bold tabular-nums focus:border-zinc-900 focus:outline-none">
                                @else
                                    <input type="text" id="setting-{{ $setting->key }}"
                                           name="settings[{{ $setting->key }}]"
                                           value="{{ old("settings.{$setting->key}", $setting->value) }}"
                                           class="mt-1.5 w-full rounded-lg border border-zinc-200 bg-white px-3 py-2 text-xs font-medium focus:border-zinc-900 focus:outline-none">
                                @endif
                                @if ($setting->deskripsi)
                                    <p class="mt-1 text-[11px] text-zinc-400">{{ $setting->deskripsi }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach

        <div class="flex justify-end bg-zinc-50/50 px-5 py-4">
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-[#c2410c] px-5 py-2 text-xs font-semibold text-white hover:bg-[#9a3412]">
                <i data-lucide="save" class="h-3.5 w-3.5"></i>
                <span>Simpan Pengaturan</span>
            </button>
        </div>
    </form>
</section>
@endsection
