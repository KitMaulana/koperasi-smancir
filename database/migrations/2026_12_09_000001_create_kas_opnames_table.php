<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kas Opname: hasil penghitungan fisik kas (tunai per pecahan + saldo rekening) dibandingkan saldo Buku Kas.
 * Hanya pencatatan (berita acara); tidak membuat jurnal.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kas_opnames')) {
            return;
        }

        Schema::create('kas_opnames', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->json('rincian_pecahan')->nullable();
            $table->decimal('total_tunai', 15, 2)->default(0);
            $table->decimal('saldo_bank', 15, 2)->default(0);
            $table->decimal('lain_lain', 15, 2)->default(0);
            $table->string('keterangan_lain', 255)->nullable();
            $table->decimal('saldo_fisik', 15, 2)->default(0);
            $table->decimal('saldo_buku', 15, 2)->default(0);
            $table->decimal('saldo_neraca', 15, 2)->default(0);
            $table->decimal('selisih', 15, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kas_opnames');
    }
};
