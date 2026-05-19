<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penjualan_seragams', function (Blueprint $table) {
            $table->id();
            $table->string('nama_siswa');
            $table->string('asal_smp')->nullable();
            $table->string('jalur_masuk')->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->string('kelas')->nullable();
            
            // Ukuran Baju
            $table->string('ukuran_putih')->nullable();
            $table->string('ukuran_batik')->nullable();
            $table->string('ukuran_olahraga')->nullable();
            $table->string('ukuran_almamater')->nullable();
            $table->string('ukuran_putih_jumat')->nullable();
            $table->string('ukuran_hitam')->nullable(); // rok/celana
            $table->string('ukuran_abu')->nullable(); // rok/celana
            
            // Status dibagikan
            $table->boolean('status_putih')->default(false);
            $table->boolean('status_batik')->default(false);
            $table->boolean('status_olahraga')->default(false);
            $table->boolean('status_almamater')->default(false);
            $table->boolean('status_putih_jumat')->default(false);
            $table->boolean('status_hitam')->default(false);
            $table->boolean('status_abu')->default(false);
            
            // Status Pembayaran Manual
            $table->boolean('status_lunas')->default(false);

            $table->timestamps();
        });

        Schema::create('pembayaran_seragams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjualan_seragam_id')->constrained('penjualan_seragams')->onDelete('cascade');
            $table->decimal('jumlah_bayar', 15, 2);
            $table->dateTime('waktu_bayar');
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_seragams');
        Schema::dropIfExists('penjualan_seragams');
    }
};
