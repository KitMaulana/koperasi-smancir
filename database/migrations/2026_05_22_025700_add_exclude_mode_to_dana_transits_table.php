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
        Schema::table('dana_transits', function (Blueprint $table) {
            $table->string('exclude_mode')->default('none')->after('exclude_calculation');
        });
        
        // Backfill existing records: if exclude_calculation is true, set exclude_mode to 'all'
        \DB::table('dana_transits')->where('exclude_calculation', true)->update(['exclude_mode' => 'all']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dana_transits', function (Blueprint $table) {
            $table->dropColumn('exclude_mode');
        });
    }
};
