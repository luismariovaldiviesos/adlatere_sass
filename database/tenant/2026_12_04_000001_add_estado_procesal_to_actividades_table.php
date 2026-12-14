<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actividades', function (Blueprint $table) {
            $table->foreignId('estado_procesal_id')
                ->nullable()
                ->after('tipo_actividad_id')
                ->constrained('estados_procesales')
                ->nullOnDelete();
        });

        DB::table('actividades')
            ->whereNull('estado_procesal_id')
            ->update([
                'estado_procesal_id' => DB::raw('(SELECT estado_procesal_id FROM juicios WHERE juicios.id = actividades.juicio_id)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('actividades', function (Blueprint $table) {
            $table->dropConstrainedForeignId('estado_procesal_id');
        });
    }
};
