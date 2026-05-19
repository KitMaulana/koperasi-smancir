<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pinjamans', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_pinjaman_id')->nullable()->after('anggota_id');
            $table->decimal('sisa_pokok_lama', 15, 2)->default(0)->after('status');
            $table->decimal('jasa_lama', 15, 2)->default(0)->after('sisa_pokok_lama');
            $table->decimal('terbayar_pokok_lama', 15, 2)->default(0)->after('jasa_lama');
            $table->decimal('dana_cair', 15, 2)->default(0)->after('terbayar_pokok_lama');

            $table->foreign('parent_pinjaman_id')->references('id')->on('pinjamans')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('pinjamans', function (Blueprint $table) {
            $table->dropForeign(['parent_pinjaman_id']);
            $table->dropColumn(['parent_pinjaman_id', 'sisa_pokok_lama', 'jasa_lama', 'terbayar_pokok_lama', 'dana_cair']);
        });
    }
};
