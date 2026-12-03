<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shift', function (Blueprint $table) {
            $table->string('nama_shift', 30)->nullable()->after('kasir_id');
            $table->decimal('pengeluaran_laci', 12, 2)->default(0)->after('modal_awal');
            $table->string('keterangan_pengeluaran', 255)->nullable()->after('pengeluaran_laci');
        });

        Schema::table('transaksi', function (Blueprint $table) {
            $table->string('no_referensi', 100)->nullable()->after('metode_bayar');
        });
    }

    public function down(): void
    {
        Schema::table('shift', function (Blueprint $table) {
            $table->dropColumn(['nama_shift', 'pengeluaran_laci', 'keterangan_pengeluaran']);
        });

        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropColumn('no_referensi');
        });
    }
};
