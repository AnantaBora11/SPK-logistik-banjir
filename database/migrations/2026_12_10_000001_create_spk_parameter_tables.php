<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kriterias', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 16)->unique();
            $table->string('nama', 150);
            $table->text('deskripsi')->nullable();
            $table->enum('sifat', ['benefit', 'cost'])->default('benefit');
            $table->string('satuan', 40)->default('unit');
            $table->decimal('bobot_evn', 10, 6)->default(0);
            $table->decimal('bobot_manual', 10, 6)->default(0);
            $table->string('regulasi_acuan', 255)->nullable();
            $table->unsignedInteger('urutan')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ahp_comparisons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kriteria_row_id')->constrained('kriterias')->cascadeOnDelete();
            $table->foreignId('kriteria_col_id')->constrained('kriterias')->cascadeOnDelete();
            $table->decimal('nilai', 12, 6)->default(1);
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->unique(['kriteria_row_id', 'kriteria_col_id'], 'ahp_pair_unique');
        });

        Schema::create('sub_kriterias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kriteria_id')->constrained('kriterias')->cascadeOnDelete();
            $table->unsignedTinyInteger('nilai_skala');
            $table->string('label', 120);
            $table->enum('operator', ['lt', 'lte', 'between', 'gt_lte', 'gte', 'gt'])->default('between');
            $table->decimal('batas_bawah', 12, 4)->nullable();
            $table->decimal('batas_atas', 12, 4)->nullable();
            $table->string('keterangan', 150)->nullable();
            $table->string('warna', 30)->default('slate');
            $table->timestamps();

            $table->index(['kriteria_id', 'nilai_skala']);
        });

        Schema::create('kloter_prioritas', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->decimal('batas_bawah', 6, 2)->default(0);
            $table->decimal('batas_atas', 6, 2)->nullable();
            $table->string('warna', 30)->default('slate');
            $table->text('rekomendasi_aksi');
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pengaturan_spks', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('label', 150);
            $table->text('value')->nullable();
            $table->string('type', 20)->default('string');
            $table->string('satuan', 40)->nullable();
            $table->string('grup', 40)->default('operasional');
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_spks');
        Schema::dropIfExists('kloter_prioritas');
        Schema::dropIfExists('sub_kriterias');
        Schema::dropIfExists('ahp_comparisons');
        Schema::dropIfExists('kriterias');
    }
};
