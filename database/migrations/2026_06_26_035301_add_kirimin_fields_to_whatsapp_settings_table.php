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
        Schema::table('whatsapp_settings', function (Blueprint $table) {
            $table->string('kirimin_api_key')->nullable()->after('fonnte_token');
            $table->string('template_simpanan_id')->default('notifikasi_simpanan')->after('template_simpanan');
            $table->string('template_pinjaman_id')->default('notifikasi_pinjaman')->after('template_pinjaman');
            $table->string('template_angsuran_id')->default('notifikasi_angsuran')->after('template_angsuran');
        });

        Schema::table('whatsapp_notifications', function (Blueprint $table) {
            $table->text('payload')->nullable()->after('pesan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_settings', function (Blueprint $table) {
            $table->dropColumn([
                'kirimin_api_key',
                'template_simpanan_id',
                'template_pinjaman_id',
                'template_angsuran_id'
            ]);
        });

        Schema::table('whatsapp_notifications', function (Blueprint $table) {
            $table->dropColumn('payload');
        });
    }
};
