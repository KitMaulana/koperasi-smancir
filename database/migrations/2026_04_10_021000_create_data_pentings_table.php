<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_pentings', function (Blueprint $row) {
            $row->id();
            $row->string('nama_file');
            $row->text('link_drive');
            $row->boolean('is_guru')->default(false);
            $row->boolean('is_siswa')->default(false);
            $row->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_pentings');
    }
};
