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
        Schema::create('riwayat_pendidikan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anak_id')->constrained('master_anak')->restrictOnDelete();
            $table->string('tahun_ajaran', 9);
            $table->date('tanggal_penetapan');
            $table->enum('tingkat', ['SD', 'SMP', 'SMA', 'SMK', 'Lainnya']);
            $table->string('kelas', 10);
            $table->string('nama_sekolah', 150);
            $table->string('alamat_sekolah')->nullable();
            $table->string('wilayah_sekolah')->nullable();
            $table->enum('status_program', ['Aktif', 'Lulus', 'Keluar', 'Cuti'])->default('Aktif');
            $table->enum('peristiwa_pendidikan', ['Naik Kelas', 'Tinggal Kelas', 'Pindah Sekolah', 'Lulus', 'Putus Sekolah'])->nullable();
            $table->text('alasan_berhenti')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('pic_input')->nullable()->constrained('users');
            $table->timestamps();

            // Constraint: Satu baris per anak per tahun ajaran
            $table->unique(['anak_id', 'tahun_ajaran']);
            $table->index(['anak_id', 'status_program']);
            $table->index(['tahun_ajaran', 'status_program']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_pendidikan');
    }
};
