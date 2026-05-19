<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop old tables first (order matters for FK)
        Schema::dropIfExists('pembayaran_seragams');
        Schema::dropIfExists('penjualan_seragams');

        // 1. Setting per Tahun Pelajaran
        Schema::create('setting_penjualan_seragams', function (Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran'); // e.g. "2026/2027"
            $table->json('jenis_seragam');      // e.g. ["Putih Abu","Pramuka","Olahraga"]
            $table->decimal('harga_paket', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Penjualan Seragam per siswa (terkait tahun)
        Schema::create('penjualan_seragams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('setting_id')->constrained('setting_penjualan_seragams')->onDelete('cascade');
            $table->string('nama_siswa');
            $table->string('asal_smp')->nullable();
            $table->string('jalur_masuk')->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->string('kelas')->nullable();
            $table->json('detail_seragam')->nullable();
            // detail_seragam stores: { "Putih Abu": {"ukuran":"XL","status":false}, ... }
            $table->boolean('beli_paket')->default(false);
            $table->decimal('total_tagihan_manual', 15, 2)->default(0);
            // For satuan: admin sets total_tagihan_manual manually
            $table->timestamps();
        });

        // 3. Pembayaran Seragam (cicilan)
        Schema::create('pembayaran_seragams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjualan_seragam_id')->constrained('penjualan_seragams')->onDelete('cascade');
            $table->decimal('jumlah_bayar', 15, 2);
            $table->date('tanggal_bayar');
            $table->dateTime('waktu_bayar');
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_seragams');
        Schema::dropIfExists('penjualan_seragams');
        Schema::dropIfExists('setting_penjualan_seragams');
    }
};
