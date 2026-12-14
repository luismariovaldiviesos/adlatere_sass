<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actividades', function (Blueprint $table) {
            $table->foreignId('firmante_user_id')
                ->nullable()
                ->after('user_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->string('firmante_nombre')->nullable()->after('firmante_user_id');
            $table->string('firmante_ci', 20)->nullable()->after('firmante_nombre');
            $table->string('firmante_matricula', 30)->nullable()->after('firmante_ci');
            $table->string('firmante_cargo', 100)->nullable()->after('firmante_matricula');
        });
    }

    public function down(): void
    {
        Schema::table('actividades', function (Blueprint $table) {
            $table->dropConstrainedForeignId('firmante_user_id');
            $table->dropColumn([
                'firmante_nombre',
                'firmante_ci',
                'firmante_matricula',
                'firmante_cargo',
            ]);
        });
    }
};
