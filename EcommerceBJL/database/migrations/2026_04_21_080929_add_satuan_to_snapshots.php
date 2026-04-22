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
            $table->string('satuan_snapshot')->nullable()->after('foto_snapshot');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('satuan_snapshot')->nullable()->after('foto_snapshot');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('carts', function (Blueprint $table) {
            $table->dropColumn('satuan_snapshot');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('satuan_snapshot');
        });
    }
};
