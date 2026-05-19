<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Setting per Tahun Pelajaran
        Schema::create('setting_modul_pelajarans', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran');
            $table->json('jenis_modul');       // e.g. ["Matematika","Fisika","Kimia"]
            $table->decimal('harga_paket', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Penjualan Modul per siswa
        Schema::create('penjualan_moduls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('setting_id')->constrained('setting_modul_pelajarans')->onDelete('cascade');
            $table->string('nama_siswa');
            $table->string('asal_smp')->nullable();
            $table->string('jalur_masuk')->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->string('kelas')->nullable();
            $table->json('detail_modul')->nullable();
            // detail_modul stores: { "Matematika": {"beli":true}, "Fisika": {"beli":false} }
            $table->boolean('beli_paket')->default(false);
            $table->integer('jumlah_modul_satuan')->default(0);
            // For satuan: how many individual modules purchased
            $table->decimal('total_tagihan_manual', 15, 2)->default(0);
            // For satuan: admin sets total price manually
            $table->timestamps();
        });

        // 3. Pembayaran Modul (cicilan)
        Schema::create('pembayaran_moduls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjualan_modul_id')->constrained('penjualan_moduls')->onDelete('cascade');
            $table->decimal('jumlah_bayar', 15, 2);
            $table->date('tanggal_bayar');
            $table->dateTime('waktu_bayar');
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_moduls');
        Schema::dropIfExists('penjualan_moduls');
        Schema::dropIfExists('setting_modul_pelajarans');
    }
};
