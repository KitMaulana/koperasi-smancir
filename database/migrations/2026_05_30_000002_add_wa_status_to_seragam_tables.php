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
        Schema::table('seragam_wa_siswas', function (Blueprint $table) {
            $table->string('status_wa', 20)->default('belum_dikirim')->after('no_wa_ortu');
            $table->timestamp('wa_sent_at')->nullable()->after('status_wa');
            $table->string('wa_error')->nullable()->after('wa_sent_at');
        });

        Schema::table('penjualan_seragams', function (Blueprint $table) {
            $table->string('status_wa_reminder', 20)->default('belum_dikirim')->after('jadwal_pengukuran');
            $table->timestamp('wa_reminder_sent_at')->nullable()->after('status_wa_reminder');
            $table->string('wa_reminder_error')->nullable()->after('wa_reminder_sent_at');
        });

        Schema::table('pembayaran_seragams', function (Blueprint $table) {
            $table->string('status_wa_konfirmasi', 20)->default('belum_dikirim')->after('nominal_transfer');
            $table->timestamp('wa_konfirmasi_sent_at')->nullable()->after('status_wa_konfirmasi');
            $table->string('wa_konfirmasi_error')->nullable()->after('wa_konfirmasi_sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seragam_wa_siswas', function (Blueprint $table) {
            $table->dropColumn(['status_wa', 'wa_sent_at', 'wa_error']);
        });

        Schema::table('penjualan_seragams', function (Blueprint $table) {
            $table->dropColumn(['status_wa_reminder', 'wa_reminder_sent_at', 'wa_reminder_error']);
        });

        Schema::table('pembayaran_seragams', function (Blueprint $table) {
            $table->dropColumn(['status_wa_konfirmasi', 'wa_konfirmasi_sent_at', 'wa_konfirmasi_error']);
        });
    }
};
