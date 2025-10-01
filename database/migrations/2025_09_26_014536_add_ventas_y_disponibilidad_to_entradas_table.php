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
        Schema::table('entradas', function (Blueprint $table) {
            $table->unsignedInteger('cantidad_vendida')->default(0)->after('stock_actual');
            $table->unsignedInteger('cantidad_disponible')->default(0)->after('cantidad_vendida');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entradas', function (Blueprint $table) {
            $table->dropColumn('cantidad_vendida');
            $table->dropColumn('cantidad_disponible');
        });
    }
};
