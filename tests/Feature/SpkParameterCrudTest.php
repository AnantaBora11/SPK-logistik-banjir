<?php

namespace Tests\Feature;

use App\Models\KloterPrioritas;
use App\Models\Kriteria;
use App\Models\PengaturanSpk;
use App\Models\SubKriteria;
use App\Services\AhpCalculatorService;
use App\Services\ScaleConverterService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpkParameterCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_admin_pages_render_without_error(): void
    {
        $this->get(route('dashboard'))->assertOk()->assertSee('Dashboard Operasi Tanggap Darurat');
        $this->get(route('kriteria.index'))->assertOk()->assertSee('Jumlah Kelompok Rentan');
        $this->get(route('kriteria.create'))->assertOk();
        $this->get(route('ahp.index'))->assertOk()->assertSee('KONSISTEN');
        $this->get(route('sub-kriteria.index'))->assertOk()->assertSee('Simulator Uji Konversi');
        $this->get(route('sub-kriteria.create'))->assertOk();
        $this->get(route('kloter.index'))->assertOk()->assertSee('KLOTER-1');
        $this->get(route('kloter.create'))->assertOk();
        $this->get(route('tahap-berikutnya'))->assertRedirect(route('aras.index'));
    }

    public function test_default_ahp_matches_excel_manual_calculation(): void
    {
        $ahp = app(AhpCalculatorService::class)->calculate(false);

        $this->assertEquals(4, $ahp['n']);
        $this->assertEqualsWithDelta(4.0244, $ahp['lambda_max'], 0.0002);
        $this->assertEqualsWithDelta(0.0081, $ahp['ci'], 0.0002);
        $this->assertEquals(0.90, $ahp['ri']);
        $this->assertEqualsWithDelta(0.0090, $ahp['cr'], 0.0002);
        $this->assertTrue($ahp['is_consistent']);

        $weights = Kriteria::aktif()->pluck('bobot_evn', 'kode');
        $this->assertEqualsWithDelta(0.4268, $weights['C1'], 0.0002);
        $this->assertEqualsWithDelta(0.1589, $weights['C2'], 0.0002);
        $this->assertEqualsWithDelta(0.2845, $weights['C3'], 0.0002);
        $this->assertEqualsWithDelta(0.1298, $weights['C4'], 0.0002);
    }

    public function test_admin_can_crud_kriteria_and_ahp_resyncs(): void
    {
        $response = $this->post(route('kriteria.store'), [
            'kode' => 'C5',
            'nama' => 'Akses Air Bersih',
            'sifat' => 'cost',
            'satuan' => 'liter/jiwa',
            'bobot_manual_persen' => 10,
            'urutan' => 5,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('kriteria.index'));
        $c5 = Kriteria::where('kode', 'C5')->firstOrFail();
        $this->assertGreaterThan(0, $c5->bobot_evn);
        $this->assertEqualsWithDelta(1.0, Kriteria::aktif()->sum('bobot_evn'), 0.001);

        $this->put(route('kriteria.update', $c5), [
            'kode' => 'C5',
            'nama' => 'Ketersediaan Air Bersih',
            'sifat' => 'cost',
            'satuan' => 'liter',
            'bobot_manual_persen' => 12,
            'urutan' => 5,
            'is_active' => '1',
        ])->assertRedirect(route('kriteria.index'));

        $this->assertSame('Ketersediaan Air Bersih', $c5->fresh()->nama);

        $this->delete(route('kriteria.destroy', $c5))->assertRedirect(route('kriteria.index'));
        $this->assertDatabaseMissing('kriterias', ['id' => $c5->id]);
        $this->assertEqualsWithDelta(1.0, Kriteria::aktif()->sum('bobot_evn'), 0.001);
    }

    public function test_admin_can_update_ahp_matrix_and_detect_inconsistency(): void
    {
        $k = Kriteria::aktif()->get()->keyBy('kode');

        // Deliberately inconsistent cyclic comparisons: C1 >> C2 >> C3 >> C1
        $response = $this->put(route('ahp.update-matrix'), [
            'pairs' => [
                $k['C1']->id . '_' . $k['C2']->id => 9,
                $k['C1']->id . '_' . $k['C3']->id => 0.111111,
                $k['C1']->id . '_' . $k['C4']->id => 5,
                $k['C2']->id . '_' . $k['C3']->id => 9,
                $k['C2']->id . '_' . $k['C4']->id => 1,
                $k['C3']->id . '_' . $k['C4']->id => 1,
            ],
        ]);

        $response->assertRedirect(route('ahp.index'));
        $response->assertSessionHas('warning');

        $ahp = app(AhpCalculatorService::class)->calculate(false);
        $this->assertFalse($ahp['is_consistent']);

        // Reset restores CR <= 0.10
        $this->post(route('ahp.reset'))->assertRedirect(route('ahp.index'));
        $this->assertTrue(app(AhpCalculatorService::class)->calculate(false)['is_consistent']);
    }

    public function test_admin_can_crud_sub_kriteria_and_convert_field_values(): void
    {
        $c1 = Kriteria::where('kode', 'C1')->firstOrFail();
        $conv = app(ScaleConverterService::class);

        $this->assertSame(5, $conv->convert($c1, 293)?->nilai_skala);
        $this->assertSame(4, $conv->convert($c1, 166)?->nilai_skala);
        $this->assertSame(1, $conv->convert($c1, 24)?->nilai_skala);

        // Update threshold on Skala 5 (> 250 instead of > 200)
        $skala5 = SubKriteria::where('kriteria_id', $c1->id)->where('nilai_skala', 5)->firstOrFail();
        $this->put(route('sub-kriteria.update', $skala5), [
            'kriteria_id' => $c1->id,
            'nilai_skala' => 5,
            'label' => 'Ekstrem',
            'operator' => 'gt',
            'batas_bawah' => 250,
            'warna' => 'rose',
        ])->assertRedirect(route('sub-kriteria.index', ['kriteria_id' => $c1->id]));

        $this->assertSame('Ekstrem', $skala5->fresh()->label);
        $this->assertSame(5, $conv->convert($c1->fresh('subKriterias'), 260)?->nilai_skala);
    }

    public function test_admin_can_crud_kloter_and_update_operational_settings(): void
    {
        $conv = app(ScaleConverterService::class);
        $this->assertSame('KLOTER-1', $conv->classifyKloter(93.54)?->kode);
        $this->assertSame('KLOTER-2', $conv->classifyKloter(62.11)?->kode);
        $this->assertSame('KLOTER-3', $conv->classifyKloter(21.72)?->kode);

        $this->post(route('kloter.store'), [
            'urutan' => 4,
            'kode' => 'KLOTER-4',
            'nama' => 'Prioritas 4 (Cadangan)',
            'batas_bawah' => 0,
            'batas_atas' => 10,
            'warna' => 'slate',
            'rekomendasi_aksi' => 'Pantau harian saja',
            'is_active' => '1',
        ])->assertRedirect(route('kloter.index'));

        $k4 = KloterPrioritas::where('kode', 'KLOTER-4')->firstOrFail();
        $this->delete(route('kloter.destroy', $k4))->assertRedirect(route('kloter.index'));

        // Operational settings update
        $this->put(route('kloter.pengaturan.update'), [
            'settings' => [
                'nama_instansi' => 'BPBD Uji Coba',
                'nama_gudang_utama' => 'Gudang Cilangkap',
                'gudang_lat' => -6.333514,
                'gudang_lng' => 106.909253,
                'batas_cr_maksimal' => 0.10,
                'konsumsi_beras_per_jiwa' => 0.45,
                'stok_awal_per_posko' => 100,
                'kecepatan_truk_banjir' => 30,
                'batas_tma_maks_cm' => 150,
                'bobot_rw_kerusakan' => 0.40,
                'bobot_tma_kerusakan' => 0.60,
            ],
        ])->assertRedirect(route('kloter.index'));

        $this->assertEqualsWithDelta(0.45, (float) PengaturanSpk::getValue('konsumsi_beras_per_jiwa'), 0.001);
        $this->assertSame('BPBD Uji Coba', PengaturanSpk::getValue('nama_instansi'));
    }

    public function test_admin_can_add_more_than_4_criteria_with_scales_and_consistent_ahp(): void
    {
        // Tambah Kriteria ke-5 (C5) dengan auto-template Skala 1-5 & redirect langsung ke AHP
        $this->post(route('kriteria.store'), [
            'kode' => 'C5',
            'nama' => 'Ketersediaan Air Bersih Posko',
            'sifat' => 'cost',
            'satuan' => 'liter/jiwa',
            'bobot_manual_persen' => 10,
            'urutan' => 5,
            'is_active' => '1',
            'scale_mode' => 'auto',
            'after_save' => 'ahp',
        ])->assertRedirect(route('ahp.index'));

        $c5 = Kriteria::where('kode', 'C5')->firstOrFail();
        $this->assertSame(5, $c5->subKriterias()->count());

        // Tambah Kriteria ke-6 (C6) dengan skala 1-5 custom langsung dari form Tambah Kriteria
        $this->post(route('kriteria.store'), [
            'kode' => 'C6',
            'nama' => 'Durasi Lama Genangan',
            'sifat' => 'benefit',
            'satuan' => 'jam',
            'bobot_manual_persen' => 5,
            'urutan' => 6,
            'is_active' => '1',
            'scale_mode' => 'custom',
            'scales' => [
                1 => ['nilai_skala' => 1, 'label' => 'Singkat', 'operator' => 'lte', 'batas_atas' => 6, 'warna' => 'emerald'],
                2 => ['nilai_skala' => 2, 'label' => 'Cukup Lama', 'operator' => 'gt_lte', 'batas_bawah' => 6, 'batas_atas' => 12, 'warna' => 'sky'],
                3 => ['nilai_skala' => 3, 'label' => 'Lama', 'operator' => 'gt_lte', 'batas_bawah' => 12, 'batas_atas' => 24, 'warna' => 'amber'],
                4 => ['nilai_skala' => 4, 'label' => 'Sangat Lama', 'operator' => 'gt_lte', 'batas_bawah' => 24, 'batas_atas' => 48, 'warna' => 'orange'],
                5 => ['nilai_skala' => 5, 'label' => 'Ekstrem', 'operator' => 'gt', 'batas_bawah' => 48, 'warna' => 'rose'],
            ],
        ])->assertRedirect(route('kriteria.index'));

        $c6 = Kriteria::where('kode', 'C6')->firstOrFail();
        $this->assertSame(5, $c6->subKriterias()->count());
        $this->assertSame(4, app(ScaleConverterService::class)->convert($c6, 36)?->nilai_skala);

        // Pastikan matriks AHP otomatis berekspansi ke 6x6 dengan RI Saaty n=6 (1,24)
        $ahp6 = app(AhpCalculatorService::class)->calculate(false);
        $this->assertSame(6, $ahp6['n']);
        $this->assertEquals(1.24, $ahp6['ri']);
        $this->assertEqualsWithDelta(1.0, Kriteria::aktif()->sum('bobot_evn'), 0.001);

        // Susun matriks 6x6 yang konsisten berdasarkan rasio terurut [6, 3, 4, 2, 2, 1]
        $k = Kriteria::aktif()->get()->keyBy('kode');
        $prior = ['C1' => 6, 'C2' => 3, 'C3' => 4, 'C4' => 2, 'C5' => 2, 'C6' => 1];
        $codes = array_keys($prior);
        $pairs = [];
        for ($i = 0; $i < count($codes); $i++) {
            for ($j = $i + 1; $j < count($codes); $j++) {
                $r = $codes[$i];
                $c = $codes[$j];
                $pairs[$k[$r]->id . '_' . $k[$c]->id] = $prior[$r] / $prior[$c];
            }
        }

        $this->put(route('ahp.update-matrix'), ['pairs' => $pairs])
            ->assertRedirect(route('ahp.index'))
            ->assertSessionHas('success');

        $ahpConsistent6 = app(AhpCalculatorService::class)->calculate(false);
        $this->assertTrue($ahpConsistent6['is_consistent']);
        $this->assertLessThanOrEqual(0.01, $ahpConsistent6['cr']);

        // Pastikan semua halaman render normal dengan 6 kriteria aktif
        $this->get(route('dashboard'))->assertOk()->assertSee('C6');
        $this->get(route('ahp.index'))->assertOk()->assertSee('6 × 6');
        $this->get(route('sub-kriteria.index'))->assertOk()->assertSee('6 Kriteria');
        $this->get(route('sub-kriteria.bulk-edit', $c5))->assertOk();

        // Uji edit massal Skala 1-5 untuk C5
        $this->put(route('sub-kriteria.bulk-update', $c5), [
            'rows' => [
                1 => ['nilai_skala' => 1, 'label' => 'Kritis', 'operator' => 'lt', 'batas_atas' => 5, 'warna' => 'rose'],
                2 => ['nilai_skala' => 2, 'label' => 'Kurang', 'operator' => 'between', 'batas_bawah' => 5, 'batas_atas' => 10, 'warna' => 'orange'],
                3 => ['nilai_skala' => 3, 'label' => 'Cukup', 'operator' => 'gt_lte', 'batas_bawah' => 10, 'batas_atas' => 15, 'warna' => 'amber'],
                4 => ['nilai_skala' => 4, 'label' => 'Baik', 'operator' => 'gt_lte', 'batas_bawah' => 15, 'batas_atas' => 20, 'warna' => 'sky'],
                5 => ['nilai_skala' => 5, 'label' => 'Melimpah', 'operator' => 'gt', 'batas_bawah' => 20, 'warna' => 'emerald'],
            ],
        ])->assertRedirect(route('sub-kriteria.index', ['kriteria_id' => $c5->id]));

        $this->assertSame(1, app(ScaleConverterService::class)->convert($c5->fresh('subKriterias'), 3)?->nilai_skala);
    }
}
