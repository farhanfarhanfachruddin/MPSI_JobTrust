<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lowongans', function (Blueprint $table) {
            $table->unsignedInteger('revisi_ke')->default(1)->after('status');
        });

        Schema::table('lamarans', function (Blueprint $table) {
            $table->unsignedInteger('lowongan_revisi_ke')->default(1)->after('lowongan_id');
        });

        $editedLowonganIds = DB::table('lamarans')
            ->join('lowongans', 'lowongans.id', '=', 'lamarans.lowongan_id')
            ->whereIn('lamarans.status', ['Ditolak Otomatis', 'Ditolak Manual'])
            ->whereColumn('lowongans.updated_at', '>', 'lamarans.tanggal_lamar')
            ->distinct()
            ->pluck('lowongans.id');

        if ($editedLowonganIds->isNotEmpty()) {
            DB::table('lowongans')
                ->whereIn('id', $editedLowonganIds->all())
                ->update(['revisi_ke' => 2]);
        }
    }

    public function down(): void
    {
        Schema::table('lamarans', function (Blueprint $table) {
            $table->dropColumn('lowongan_revisi_ke');
        });

        Schema::table('lowongans', function (Blueprint $table) {
            $table->dropColumn('revisi_ke');
        });
    }
};
