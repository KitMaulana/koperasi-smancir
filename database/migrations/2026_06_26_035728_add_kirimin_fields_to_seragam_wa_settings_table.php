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
        Schema::table('seragam_wa_settings', function (Blueprint $table) {
            $table->string('template_penawaran_id')->default('seragam_penawaran')->after('template_penawaran');
            $table->string('template_reminder_id')->default('seragam_reminder')->after('template_reminder');
            $table->string('template_konfirmasi_id')->default('seragam_konfirmasi')->after('template_konfirmasi');
            $table->string('template_penolakan_id')->default('seragam_penolakan')->after('template_penolakan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seragam_wa_settings', function (Blueprint $table) {
            $table->dropColumn([
                'template_penawaran_id',
                'template_reminder_id',
                'template_konfirmasi_id',
                'template_penolakan_id',
            ]);
        });
    }
};
