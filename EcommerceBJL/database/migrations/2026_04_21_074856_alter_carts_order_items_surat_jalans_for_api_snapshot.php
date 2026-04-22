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
        Schema::table('carts', function (Blueprint $table) {
            $table->string('nama_barang_snapshot')->nullable()->after('kode_barang');
            $table->decimal('harga_snapshot', 15, 2)->nullable()->after('nama_barang_snapshot');
            $table->string('foto_snapshot', 500)->nullable()->after('harga_snapshot');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('nama_barang_snapshot')->nullable()->after('kode_barang');
            $table->decimal('harga_snapshot', 15, 2)->nullable()->after('nama_barang_snapshot');
            $table->string('foto_snapshot', 500)->nullable()->after('harga_snapshot');
        });

        Schema::table('surat_jalan_details', function (Blueprint $table) {
            $table->string('nama_barang_snapshot')->nullable()->after('kode_barang');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            $table->dropColumn(['nama_barang_snapshot', 'harga_snapshot', 'foto_snapshot']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['nama_barang_snapshot', 'harga_snapshot', 'foto_snapshot']);
        });

        Schema::table('surat_jalan_details', function (Blueprint $table) {
            $table->dropColumn(['nama_barang_snapshot']);
        });
    }
};
