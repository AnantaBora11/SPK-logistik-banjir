<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alternatifs', function (Blueprint $table) {
            $table->id();
            $table->string('dataset', 32)->default('dki_jan2026')->index();
            $table->string('kode', 24);
            $table->string('nama', 150);
            $table->string('kecamatan', 100)->nullable();
            $table->string('kota_kabupaten', 100)->nullable();
            $table->unsignedInteger('jumlah_pengungsi')->default(0);
            $table->unsignedInteger('jumlah_posko')->default(1);
            $table->unsignedInteger('tma_maks_cm')->nullable();
            $table->unsignedInteger('rw_terdampak')->nullable();
            $table->unsignedInteger('total_rw')->nullable();
            $table->decimal('jarak_km', 8, 2)->nullable();
            $table->text('catatan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['dataset', 'kode'], 'alternatif_dataset_kode_unique');
        });

        Schema::create('alternatif_nilais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alternatif_id')->constrained('alternatifs')->cascadeOnDelete();
            $table->foreignId('kriteria_id')->constrained('kriterias')->cascadeOnDelete();
            $table->decimal('nilai_mentah', 14, 4);
            $table->string('catatan', 200)->nullable();
            $table->timestamps();

            $table->unique(['alternatif_id', 'kriteria_id'], 'alternatif_kriteria_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alternatif_nilais');
        Schema::dropIfExists('alternatifs');
    }
};
