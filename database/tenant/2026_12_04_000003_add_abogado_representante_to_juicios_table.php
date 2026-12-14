<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('juicios', function (Blueprint $table) {
            $table->foreignId('abogado_representante_id')
                ->nullable()
                ->after('unidad_id')
                ->constrained('users')
                ->nullOnDelete();
        });

        DB::statement("
            UPDATE juicios
            SET abogado_representante_id = (
                SELECT juicio_user.user_id
                FROM juicio_user
                WHERE juicio_user.juicio_id = juicios.id
                  AND LOWER(juicio_user.rol_en_juicio) LIKE '%patrocinador%'
                ORDER BY juicio_user.created_at ASC, juicio_user.id ASC
                LIMIT 1
            )
            WHERE abogado_representante_id IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('juicios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('abogado_representante_id');
        });
    }
};
