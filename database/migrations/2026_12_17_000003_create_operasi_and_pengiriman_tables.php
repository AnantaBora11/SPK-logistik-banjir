<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operasi_bencanas', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 32)->unique();
            $table->string('nama', 180);
            $table->string('jenis_bencana', 60)->default('Banjir');
            $table->string('wilayah', 150)->default('Provinsi DKI Jakarta');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->enum('status', ['aktif', 'siaga', 'selesai'])->default('aktif');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::table('alternatifs', function (Blueprint $table) {
            $table->foreignId('operasi_bencana_id')
                ->nullable()
                ->after('id')
                ->constrained('operasi_bencanas')
                ->cascadeOnDelete();
            $table->string('status_distribusi', 24)->default('menunggu')->after('is_active');
            $table->decimal('stok_beras_kg', 10, 2)->nullable()->after('jumlah_posko');
        });

        Schema::create('pengiriman_logistiks', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_spp', 40)->unique();
            $table->foreignId('operasi_bencana_id')->constrained('operasi_bencanas')->cascadeOnDelete();
            $table->foreignId('alternatif_id')->constrained('alternatifs')->cascadeOnDelete();
            $table->string('kloter_kode', 30)->nullable();
            $table->decimal('skor_aras_saat_kirim', 6, 2)->nullable();
            $table->string('armada', 120);
            $table->string('penanggung_jawab', 120)->nullable();
            $table->decimal('volume_beras_kg', 10, 2)->default(0);
            $table->unsignedInteger('paket_rentan')->default(0);
            $table->unsignedInteger('paket_sembako')->default(0);
            $table->enum('status', ['dalam_perjalanan', 'diterima', 'dibatalkan'])->default('dalam_perjalanan');
            $table->timestamp('waktu_berangkat')->nullable();
            $table->timestamp('waktu_diterima')->nullable();
            $table->string('penerima_posko', 120)->nullable();
            $table->decimal('c3_sebelum', 10, 2)->nullable();
            $table->decimal('c3_sesudah', 10, 2)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['operasi_bencana_id', 'status']);
        });

        // Migrasi data lama jika sudah ada di database lokal (hapus simulasi, tautkan DKI ke OPS-2026-01)
        if (DB::table('alternatifs')->exists()) {
            DB::table('alternatifs')->whereIn('dataset', ['simulasi', 'sampel_uts'])->delete();

            $opId = DB::table('operasi_bencanas')->insertGetId([
                'kode' => 'OPS-2026-01',
                'nama' => 'Tanggap Darurat Banjir DKI Jakarta — Januari 2026',
                'jenis_bencana' => 'Banjir',
                'wilayah' => 'Provinsi DKI Jakarta (5 Kota Administrasi)',
                'tanggal_mulai' => '2026-01-18',
                'status' => 'aktif',
                'keterangan' => 'Operasi tanggap darurat banjir lintas 5 kota administrasi berdasarkan data kejadian BPBD Provinsi DKI Jakarta.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('alternatifs')
                ->whereNull('operasi_bencana_id')
                ->update([
                    'operasi_bencana_id' => $opId,
                    'dataset' => 'OPS-2026-01',
                    'stok_beras_kg' => DB::raw('jumlah_posko * 75'),
                ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengiriman_logistiks');

        Schema::table('alternatifs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('operasi_bencana_id');
            $table->dropColumn(['status_distribusi', 'stok_beras_kg']);
        });

        Schema::dropIfExists('operasi_bencanas');
    }
};
