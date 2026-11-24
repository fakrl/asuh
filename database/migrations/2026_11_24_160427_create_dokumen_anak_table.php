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
        Schema::create('dokumen_anak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anak_id')->constrained('master_anak')->restrictOnDelete();
            $table->string('jenis_dokumen');
            $table->string('tahun_ajaran', 9)->nullable();
            $table->enum('semester', ['Ganjil', 'Genap'])->nullable();
            $table->date('tanggal_dokumen')->nullable();
            $table->string('nama_file')->nullable();
            $table->string('link_dokumen', 500)->nullable();
            $table->enum('status_dokumen', ['Tersedia', 'Belum tersedia', 'Perlu diperbarui'])->default('Belum tersedia');
            $table->string('pic')->nullable();
            $table->timestamps();

            // Index
            $table->index(['anak_id', 'jenis_dokumen']);
            $table->index('status_dokumen');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dokumen_anak');
    }
};
