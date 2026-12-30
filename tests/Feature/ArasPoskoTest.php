<?php

namespace Tests\Feature;

use App\Models\Alternatif;
use App\Models\AlternatifNilai;
use App\Models\Kriteria;
use App\Models\OperasiBencana;
use App\Models\PengirimanLogistik;
use App\Services\ArasCalculatorService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ArasPoskoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_bpbd_operational_pages_render_without_academic_or_simulation_labels(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Operasi Tanggap Darurat')
            ->assertSee('Kampung Melayu')
            ->assertDontSee('Ananta Bora')
            ->assertDontSee('231210036')
            ->assertDontSee('Posko Sukamaju');

        $this->get(route('operasi.index'))->assertOk()->assertSee('OPS-2026-01');
        $this->get(route('operasi.create'))->assertOk();
        $this->get(route('posko.index'))->assertOk()->assertSee('Kampung Melayu')->assertDontSee('Posko Sukamaju');
        $this->get(route('posko.create'))->assertOk();
        $this->get(route('aras.index'))->assertOk()->assertSee('Kampung Melayu')->assertSee('93,54%');
        $this->get(route('aras.index', ['tab' => 'matriks']))->assertOk()->assertSee('Langkah 1');
        $this->get(route('pengiriman.index'))->assertOk()->assertSee('Pengiriman Logistik');
        $this->get(route('pengiriman.create'))->assertOk()->assertSee('Berangkatkan Armada');
    }

    public function test_aras_34_kelurahan_dki_matches_excel_manual_exact(): void
    {
        $operasi = OperasiBencana::where('kode', 'OPS-2026-01')->firstOrFail();
        $res = app(ArasCalculatorService::class)->calculate($operasi);

        $this->assertTrue($res['ready']);
        $this->assertCount(34, $res['rankings']);
        $this->assertSame(7612, $res['total_pengungsi']);
        $this->assertEqualsWithDelta(38.77, $res['avg_ki_percent'], 0.05);

        foreach ($res['col_sum_norm'] as $sum) {
            $this->assertEqualsWithDelta(1.0, $sum, 0.0001);
        }

        $byRank = collect($res['rankings'])->keyBy('rank');

        $this->assertSame('A18', $byRank[1]['alternatif']->kode);
        $this->assertEqualsWithDelta(93.54, $byRank[1]['score_percent'], 0.02);
        $this->assertSame('KLOTER-1', $byRank[1]['kloter']->kode);

        $this->assertSame('A26', $byRank[2]['alternatif']->kode);
        $this->assertEqualsWithDelta(75.19, $byRank[2]['score_percent'], 0.02);

        $this->assertSame('A6', $byRank[3]['alternatif']->kode);
        $this->assertEqualsWithDelta(74.11, $byRank[3]['score_percent'], 0.02);

        // Pemecah seri #11 Karet Tengsin (66 rentan) vs #12 Cawang (51 rentan)
        $this->assertSame('A13', $byRank[11]['alternatif']->kode);
        $this->assertSame('A19', $byRank[12]['alternatif']->kode);
        $this->assertTrue($byRank[11]['is_tied']);
        $this->assertTrue($byRank[12]['is_tied']);

        // Cililitan terdekat tapi peringkat #13
        $this->assertSame('A20', $byRank[13]['alternatif']->kode);
        $this->assertEqualsWithDelta(38.15, $byRank[13]['score_percent'], 0.02);

        // Terakhir #34 Lagoa
        $this->assertSame('A29', $byRank[34]['alternatif']->kode);
        $this->assertEqualsWithDelta(21.72, $byRank[34]['score_percent'], 0.02);

        // Distribusi kloter: 3 / 13 / 18
        $kloterCounts = collect($res['kloter_summary'])->mapWithKeys(fn ($k) => [$k['kloter']->kode => $k['count']]);
        $this->assertSame(3, $kloterCounts['KLOTER-1']);
        $this->assertSame(13, $kloterCounts['KLOTER-2']);
        $this->assertSame(18, $kloterCounts['KLOTER-3']);
    }

    public function test_operator_can_crud_switch_and_close_operasi_bencana(): void
    {
        $resp = $this->post(route('operasi.store'), [
            'kode' => 'OPS-2026-02',
            'nama' => 'Tanggap Darurat Banjir Rob Pesisir Utara',
            'jenis_bencana' => 'Banjir Rob',
            'wilayah' => 'Jakarta Utara',
            'tanggal_mulai' => '2026-02-10',
            'status' => OperasiBencana::STATUS_AKTIF,
            'keterangan' => 'Pasang purnama dan hujan lokal.',
        ]);

        $op2 = OperasiBencana::where('kode', 'OPS-2026-02')->firstOrFail();
        $resp->assertRedirect(route('posko.index', ['operasi_id' => $op2->id]));

        $this->put(route('operasi.update', $op2), [
            'kode' => 'OPS-2026-02',
            'nama' => 'Operasi Banjir Rob Pesisir Utara (Update)',
            'jenis_bencana' => 'Banjir Rob',
            'wilayah' => 'Jakarta Utara',
            'tanggal_mulai' => '2026-02-10',
            'status' => OperasiBencana::STATUS_SIAGA,
        ])->assertRedirect(route('operasi.index'));

        $this->assertSame(OperasiBencana::STATUS_SIAGA, $op2->fresh()->status);

        $this->post(route('operasi.switch', $op2))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('active_operasi_id', $op2->id);

        $this->patch(route('operasi.close', $op2))->assertRedirect(route('operasi.index'));
        $this->assertSame(OperasiBencana::STATUS_SELESAI, $op2->fresh()->status);
        $this->assertNotNull($op2->fresh()->tanggal_selesai);

        // Operasi selesai tampil di tab Arsip & tidak lagi bercampur di daftar tab Berjalan
        $this->get(route('operasi.index', ['tab' => 'arsip']))
            ->assertOk()
            ->assertSee('OPS-2026-02')
            ->assertSee('ARSIP')
            ->assertViewHas('operasis', fn ($ops) => $ops->pluck('kode')->contains('OPS-2026-02'));
        $this->get(route('operasi.index', ['tab' => 'berjalan']))
            ->assertOk()
            ->assertViewHas('operasis', fn ($ops) => $ops->pluck('kode')->doesntContain('OPS-2026-02'));

        // Aktifkan kembali dari arsip
        $this->patch(route('operasi.reopen', $op2))->assertRedirect(route('operasi.index', ['tab' => 'berjalan']));
        $this->assertSame(OperasiBencana::STATUS_AKTIF, $op2->fresh()->status);
        $this->assertNull($op2->fresh()->tanggal_selesai);

        $this->delete(route('operasi.destroy', $op2))->assertRedirect(route('operasi.index'));
        $this->assertDatabaseMissing('operasi_bencanas', ['id' => $op2->id]);
    }

    public function test_operator_can_crud_posko_and_import_export_csv(): void
    {
        $operasi = OperasiBencana::create([
            'kode' => 'OPS-2026-03',
            'nama' => 'Operasi Uji Coba Banjir',
            'wilayah' => 'Jakarta Selatan',
            'tanggal_mulai' => now()->toDateString(),
            'status' => OperasiBencana::STATUS_AKTIF,
        ]);

        $ks = Kriteria::aktif()->get()->keyBy('kode');

        $this->post(route('posko.store'), [
            'operasi_bencana_id' => $operasi->id,
            'kode' => 'K1',
            'nama' => 'Posko Bukit Duri',
            'kecamatan' => 'Tebet',
            'kota_kabupaten' => 'Jakarta Selatan',
            'jumlah_pengungsi' => 500,
            'jumlah_posko' => 2,
            'stok_beras_kg' => 150,
            'is_active' => '1',
            'nilai' => [
                $ks['C1']->id => 140,
                $ks['C2']->id => 65,
                $ks['C3']->id => 0.75,
                $ks['C4']->id => 35,
            ],
        ])->assertRedirect(route('posko.index', ['operasi_id' => $operasi->id]));

        $alt = Alternatif::where('operasi_bencana_id', $operasi->id)->where('kode', 'K1')->firstOrFail();

        $this->put(route('posko.update', $alt), [
            'operasi_bencana_id' => $operasi->id,
            'kode' => 'K1',
            'nama' => 'Posko Bukit Duri Timur',
            'jumlah_pengungsi' => 520,
            'jumlah_posko' => 2,
            'stok_beras_kg' => 150,
            'is_active' => '1',
            'nilai' => [
                $ks['C1']->id => 160,
                $ks['C2']->id => 70,
                $ks['C3']->id => 0.72,
                $ks['C4']->id => 35,
            ],
        ])->assertRedirect(route('posko.index', ['operasi_id' => $operasi->id]));

        $this->assertSame('Posko Bukit Duri Timur', $alt->fresh()->nama);

        $this->get(route('posko.template-csv'))->assertOk();
        $this->get(route('aras.export-csv', ['operasi_id' => $operasi->id]))->assertOk();

        $csv = "kode,nama,kecamatan,kota_kabupaten,jumlah_pengungsi,jumlah_posko,C1,C2,C3,C4\n"
            . "K2,Posko Impor CSV,Cipayung,Jakarta Timur,300,2,90,45,1.25,25\n";
        $file = UploadedFile::fake()->createWithContent('import.csv', $csv);

        $this->post(route('posko.import-csv'), [
            'operasi_bencana_id' => $operasi->id,
            'csv_file' => $file,
        ])->assertRedirect(route('posko.index', ['operasi_id' => $operasi->id]));

        $this->assertDatabaseHas('alternatifs', ['operasi_bencana_id' => $operasi->id, 'kode' => 'K2']);

        $this->delete(route('posko.destroy', $alt))->assertRedirect(route('posko.index', ['operasi_id' => $operasi->id]));
        $this->assertDatabaseMissing('alternatifs', ['id' => $alt->id]);
    }

    public function test_closed_loop_dispatch_spp_and_c3_stock_feedback_updates_aras_priority(): void
    {
        $operasi = OperasiBencana::where('kode', 'OPS-2026-01')->firstOrFail();
        $kampungMelayu = Alternatif::where('operasi_bencana_id', $operasi->id)->where('kode', 'A18')->firstOrFail();
        $semperBarat = Alternatif::where('operasi_bencana_id', $operasi->id)->where('kode', 'A26')->firstOrFail();
        $c3Kriteria = Kriteria::where('kode', 'C3')->firstOrFail();

        // 1. Berangkatkan armada ke #1 Kampung Melayu (1.375 kg beras untuk 3 hari buffer stock)
        $response = $this->post(route('pengiriman.store'), [
            'operasi_bencana_id' => $operasi->id,
            'alternatif_id' => $kampungMelayu->id,
            'armada' => 'Truk Logistik BPBD 01',
            'penanggung_jawab' => 'Regu TRC Timur',
            'volume_beras_kg' => 1375,
            'paket_rentan' => 293,
            'paket_sembako' => 285,
            'catatan' => 'Prioritas Kloter 1 gelombang pertama.',
        ]);

        $pengiriman = PengirimanLogistik::firstOrFail();
        $response->assertRedirect(route('pengiriman.show', $pengiriman));
        $this->assertSame(PengirimanLogistik::STATUS_PERJALANAN, $pengiriman->status);
        $this->assertSame('KLOTER-1', $pengiriman->kloter_kode);
        $this->assertSame(Alternatif::STATUS_DIKIRIM, $kampungMelayu->fresh()->status_distribusi);

        // Halaman cetak SPP harus tampil sempurna
        $this->get(route('pengiriman.show', $pengiriman))
            ->assertOk()
            ->assertSee($pengiriman->nomor_spp)
            ->assertSee('Kampung Melayu')
            ->assertSee('1.375 kg');

        // Pencarian SPP & posko pada halaman pengiriman bekerja akurat
        $this->get(route('pengiriman.index', ['q' => 'Kampung Melayu']))
            ->assertOk()
            ->assertSee($pengiriman->nomor_spp);
        $this->get(route('pengiriman.index', ['q' => 'TIDAK_ADA_SPP_XYZ']))
            ->assertOk()
            ->assertDontSee($pengiriman->nomor_spp);

        // 2. Konfirmasi penerimaan bantuan di posko -> Closed-Loop C3 Feedback!
        $this->patch(route('pengiriman.terima', $pengiriman), [
            'penerima_posko' => 'Budi Santoso (Koordinator Posko)',
        ])->assertRedirect(route('pengiriman.index', ['operasi_id' => $operasi->id]));

        $pengiriman->refresh();
        $kampungMelayu->refresh();

        $this->assertSame(PengirimanLogistik::STATUS_DITERIMA, $pengiriman->status);
        $this->assertSame('Budi Santoso (Koordinator Posko)', $pengiriman->penerima_posko);
        $this->assertEqualsWithDelta(0.99, (float) $pengiriman->c3_sebelum, 0.02);
        $this->assertGreaterThan(3.5, (float) $pengiriman->c3_sesudah);
        $this->assertSame(Alternatif::STATUS_TERSUPLAI, $kampungMelayu->status_distribusi);

        $c3Updated = AlternatifNilai::where('alternatif_id', $kampungMelayu->id)
            ->where('kriteria_id', $c3Kriteria->id)
            ->value('nilai_mentah');
        $this->assertEqualsWithDelta((float) $pengiriman->c3_sesudah, (float) $c3Updated, 0.01);

        // 3. Verifikasi ARAS otomatis memperbarui peringkat (#1 berpindah ke A26 Semper Barat!)
        $afterAras = app(ArasCalculatorService::class)->calculate($operasi);
        $this->assertSame('A26', $afterAras['rankings'][0]['alternatif']->kode);

        // 4. Uji pembatalan pengiriman mengembalikan status posko ke menunggu
        $this->post(route('pengiriman.store'), [
            'operasi_bencana_id' => $operasi->id,
            'alternatif_id' => $semperBarat->id,
            'armada' => 'Truk Logistik BPBD 02',
            'volume_beras_kg' => 750,
            'paket_rentan' => 153,
            'paket_sembako' => 157,
        ]);
        $p2 = PengirimanLogistik::latest('id')->firstOrFail();
        $this->assertSame(Alternatif::STATUS_DIKIRIM, $semperBarat->fresh()->status_distribusi);

        $this->patch(route('pengiriman.batalkan', $p2))
            ->assertRedirect(route('pengiriman.index', ['operasi_id' => $operasi->id]));

        $this->assertSame(PengirimanLogistik::STATUS_DIBATALKAN, $p2->fresh()->status);
        $this->assertSame(Alternatif::STATUS_MENUNGGU, $semperBarat->fresh()->status_distribusi);
    }

    public function test_aras_works_end_to_end_with_5_dynamic_criteria_after_bulk_fill(): void
    {
        $operasi = OperasiBencana::create([
            'kode' => 'OPS-C5-TEST',
            'nama' => 'Operasi Uji 5 Kriteria',
            'wilayah' => 'Jakarta Timur',
            'tanggal_mulai' => now()->toDateString(),
            'status' => OperasiBencana::STATUS_AKTIF,
        ]);

        $ks = Kriteria::aktif()->get()->keyBy('kode');
        foreach (['T1' => [200, 70, 0.8, 35], 'T2' => [120, 45, 1.5, 50], 'T3' => [40, 20, 3.0, 25]] as $kode => $vals) {
            $alt = Alternatif::create([
                'operasi_bencana_id' => $operasi->id,
                'dataset' => $operasi->kode,
                'kode' => $kode,
                'nama' => "Posko {$kode}",
                'jumlah_pengungsi' => 300,
                'jumlah_posko' => 2,
                'is_active' => true,
            ]);
            AlternatifNilai::create(['alternatif_id' => $alt->id, 'kriteria_id' => $ks['C1']->id, 'nilai_mentah' => $vals[0]]);
            AlternatifNilai::create(['alternatif_id' => $alt->id, 'kriteria_id' => $ks['C2']->id, 'nilai_mentah' => $vals[1]]);
            AlternatifNilai::create(['alternatif_id' => $alt->id, 'kriteria_id' => $ks['C3']->id, 'nilai_mentah' => $vals[2]]);
            AlternatifNilai::create(['alternatif_id' => $alt->id, 'kriteria_id' => $ks['C4']->id, 'nilai_mentah' => $vals[3]]);
        }

        // Tambahkan kriteria ke-5 (C5)
        $this->post(route('kriteria.store'), [
            'kode' => 'C5',
            'nama' => 'Ketersediaan Air Bersih',
            'sifat' => 'cost',
            'satuan' => 'liter/jiwa',
            'urutan' => 5,
            'is_active' => '1',
            'scale_mode' => 'auto',
        ])->assertRedirect(route('kriteria.index'));

        $c5 = Kriteria::where('kode', 'C5')->firstOrFail();

        $before = app(ArasCalculatorService::class)->calculate($operasi);
        $this->assertFalse($before['ready']);
        $this->assertCount(3, $before['incomplete_alternatifs']);

        $alts = Alternatif::where('operasi_bencana_id', $operasi->id)->get();
        $bulkValues = [];
        foreach ($alts as $idx => $a) {
            $bulkValues[$a->id] = ($idx + 1) * 20;
        }

        $this->put(route('posko.bulk-fill.store', $c5), [
            'operasi_id' => $operasi->id,
            'values' => $bulkValues,
        ])->assertRedirect(route('posko.index', ['operasi_id' => $operasi->id]));

        $after = app(ArasCalculatorService::class)->calculate($operasi);
        $this->assertTrue($after['ready']);
        $this->assertCount(5, $after['kriterias']);
        $this->assertCount(5, $after['a0']);
        $this->assertCount(3, $after['rankings']);
        foreach ($after['col_sum_norm'] as $sum) {
            $this->assertEqualsWithDelta(1.0, $sum, 0.0001);
        }

        $this->get(route('aras.index', ['operasi_id' => $operasi->id, 'tab' => 'matriks']))
            ->assertOk()
            ->assertSee('C5');
    }
}
