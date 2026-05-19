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
        Schema::create('buku_kas_seragams', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('keterangan');
            $table->decimal('kredit', 15, 2)->default(0); // Pemasukan (Sesuai instruksi)
            $table->decimal('debit', 15, 2)->default(0);  // Pengeluaran (Sesuai instruksi)
            $table->string('tahun_pelajaran', 20);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buku_kas_seragams');
    }
};
