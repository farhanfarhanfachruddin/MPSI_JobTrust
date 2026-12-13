<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pencari_kerjas', function (Blueprint $table): void {
            $table->enum('pendidikan_terakhir', ['SD', 'SMP', 'SMA/SMK', 'D3', 'S1', 'S2', 'S3'])->nullable()->change();
        });

        Schema::table('kriteria_lowongans', function (Blueprint $table): void {
            $table->enum('min_pendidikan', ['SD', 'SMP', 'SMA/SMK', 'D3', 'S1', 'S2', 'S3'])->change();
        });
    }

    public function down(): void
    {
        Schema::table('pencari_kerjas', function (Blueprint $table): void {
            $table->enum('pendidikan_terakhir', ['SMA/SMK', 'D3', 'S1', 'S2', 'S3'])->nullable()->change();
        });

        Schema::table('kriteria_lowongans', function (Blueprint $table): void {
            $table->enum('min_pendidikan', ['SMA/SMK', 'D3', 'S1', 'S2', 'S3'])->change();
        });
    }
};
