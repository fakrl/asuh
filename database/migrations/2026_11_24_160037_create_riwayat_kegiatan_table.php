<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('riwayat_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anak_id')->constrained('master_anak')->restrictOnDelete();
            $table->date('tanggal_kegiatan');
            $table->string('tahun_ajaran_laporan', 9);
            $table->string('agenda')->nullable();
            $table->string('bentuk_kegiatan');
            $table->string('nama_kegiatan');
            $table->string('event')->nullable();
            $table->string('wilayah')->nullable();
            $table->decimal('nominal', 15, 2)->nullable();
            $table->string('pic')->nullable();
            $table->string('periode')->nullable();
            $table->unsignedTinyInteger('bulan_spp')->nullable();
            $table->string('tahun_ajaran_spp', 9)->nullable();
            $table->text('kondisi_terbaru_anak')->nullable();
            $table->text('hasil_observasi')->nullable();
            $table->text('cerita_home_visit')->nullable();
            $table->text('cerita_anak')->nullable();
            $table->text('cerita_orang_tua')->nullable();
            $table->foreignId('riwayat_pendidikan_id')->nullable()->constrained('riwayat_pendidikan')->nullOnDelete();
            $table->foreignId('pic_input')->nullable()->constrained('users');
            $table->timestamps();

            // Index
            $table->index(['anak_id', 'tanggal_kegiatan']);
            $table->index('bentuk_kegiatan');
            $table->index('tahun_ajaran_laporan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_kegiatan');
    }
};
