<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultas', function (Blueprint $table) {
            $table->unsignedBigInteger('pago_registrado_por')->nullable()->after('comprobante_ruta');
            $table->timestamp('pago_registrado_en')->nullable()->after('pago_registrado_por');
        });
    }

    public function down(): void
    {
        Schema::table('consultas', function (Blueprint $table) {
            $table->dropColumn(['pago_registrado_por', 'pago_registrado_en']);
        });
    }
};
