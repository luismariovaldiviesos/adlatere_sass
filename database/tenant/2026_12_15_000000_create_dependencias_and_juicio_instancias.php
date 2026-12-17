<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('unidads') && !Schema::hasTable('dependencias')) {
            Schema::rename('unidads', 'dependencias');
        }

        if (Schema::hasTable('dependencias')) {
            Schema::table('dependencias', function (Blueprint $table) {
                if (!Schema::hasColumn('dependencias', 'tipo')) {
                    $table->string('tipo', 40)->default('UNIDAD_JUDICIAL')->after('nombre')->index();
                }
                if (!Schema::hasColumn('dependencias', 'nivel')) {
                    $table->string('nivel', 30)->nullable()->after('tipo');
                }
                if (!Schema::hasColumn('dependencias', 'activo')) {
                    $table->boolean('activo')->default(true)->after('canton_id');
                }
            });

            DB::table('dependencias')->whereNull('nivel')->update(['nivel' => 'PRIMERA']);
        }

        if (!Schema::hasTable('tipos_instancia')) {
            Schema::create('tipos_instancia', function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 40)->unique();
                $table->string('nombre', 120);
                $table->unsignedSmallInteger('orden')->default(0);
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tipos_recurso')) {
            Schema::create('tipos_recurso', function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 40)->unique();
                $table->string('nombre', 120);
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tipos_accion')) {
            Schema::create('tipos_accion', function (Blueprint $table) {
                $table->id();
                $table->foreignId('materia_id')->nullable()->constrained('materias')->nullOnDelete();
                $table->string('codigo', 40);
                $table->string('nombre', 120);
                $table->boolean('requiere_fiscalia')->default(false);
                $table->unsignedSmallInteger('orden')->default(0);
                $table->boolean('activo')->default(true);
                $table->timestamps();
                $table->unique(['materia_id', 'codigo'], 'tipos_accion_materia_codigo_unique');
            });
        }

        if (Schema::hasTable('procedimientos') && !Schema::hasColumn('procedimientos', 'tipo_accion_id')) {
            Schema::table('procedimientos', function (Blueprint $table) {
                $table->foreignId('tipo_accion_id')->nullable()->after('materia_id')
                    ->constrained('tipos_accion')->nullOnDelete();
            });
        }

        if (Schema::hasTable('fase')) {
            Schema::table('fase', function (Blueprint $table) {
                if (!Schema::hasColumn('fase', 'tipo_accion_id')) {
                    $table->foreignId('tipo_accion_id')->nullable()->after('materia_id')
                        ->constrained('tipos_accion')->nullOnDelete();
                }
                if (!Schema::hasColumn('fase', 'tipo_instancia_id')) {
                    $table->foreignId('tipo_instancia_id')->nullable()->after('tipo_accion_id')
                        ->constrained('tipos_instancia')->nullOnDelete();
                }
                if (!Schema::hasColumn('fase', 'orden')) {
                    $table->unsignedSmallInteger('orden')->default(0)->after('tipo_instancia_id');
                }
                if (!Schema::hasColumn('fase', 'institucion_activa')) {
                    $table->string('institucion_activa', 120)->nullable()->after('orden');
                }
            });

            // La fase debe poder repetirse por materia (ej. Juicio Civil / Juicio Penal).
            try {
                Schema::table('fase', function (Blueprint $table) {
                    $table->dropUnique('fase_nombre_unique');
                    $table->unique(['materia_id', 'nombre'], 'fase_materia_nombre_unique');
                });
            } catch (\Throwable $e) {
                // Si el índice ya fue reemplazado en una ejecución previa, continuar.
            }
        }

        if (!Schema::hasTable('juicio_instancias')) {
            Schema::create('juicio_instancias', function (Blueprint $table) {
                $table->id();
                $table->foreignId('juicio_id')->constrained('juicios')->cascadeOnDelete();
                $table->unsignedSmallInteger('secuencia')->default(1);
                $table->foreignId('tipo_instancia_id')->constrained('tipos_instancia')->onDelete('restrict');
                $table->foreignId('tipo_recurso_id')->nullable()->constrained('tipos_recurso')->nullOnDelete();
                $table->string('recurrente', 40)->nullable();
                $table->foreignId('dependencia_id')->nullable()->constrained('dependencias')->nullOnDelete();
                $table->foreignId('estado_procesal_id')->nullable()->constrained('estados_procesales')->nullOnDelete();
                $table->date('fecha_ingreso');
                $table->date('fecha_resolucion')->nullable();
                $table->boolean('es_actual')->default(false);
                $table->text('observaciones')->nullable();
                $table->timestamps();

                $table->unique(['juicio_id', 'secuencia'], 'juicio_instancia_secuencia_unique');
                $table->index(['juicio_id', 'es_actual'], 'juicio_instancia_actual_index');
            });
        }

        if (!Schema::hasTable('juicio_instancia_funcionario')) {
            Schema::create('juicio_instancia_funcionario', function (Blueprint $table) {
                $table->id();
                $table->foreignId('juicio_instancia_id')->constrained('juicio_instancias')->cascadeOnDelete();
                $table->foreignId('funcionario_id')->constrained('funcionarios')->onDelete('restrict');
                $table->string('rol', 100);
                $table->boolean('es_ponente')->default(false);
                $table->date('fecha_desde')->nullable();
                $table->date('fecha_hasta')->nullable();
                $table->timestamps();

                $table->unique(['juicio_instancia_id', 'funcionario_id', 'rol'], 'juicio_instancia_funcionario_unique');
            });
        }

        $this->agregarInstanciaACamposOperativos();

        if (Schema::hasTable('juicios')) {
            Schema::table('juicios', function (Blueprint $table) {
                if (!Schema::hasColumn('juicios', 'numero_expediente_fiscal')) {
                    $table->string('numero_expediente_fiscal', 120)->nullable()->after('cod_satje');
                    $table->unique('numero_expediente_fiscal', 'juicios_numero_expediente_fiscal_unique');
                }
            });

            // En penal público el proceso nace en Fiscalía y aún no tiene número SATJE.
            DB::statement('ALTER TABLE `juicios` MODIFY `cod_satje` VARCHAR(255) NULL');
        }

        $this->sembrarCatalogosBase();
        $this->migrarDatosExistentes();
    }

    public function down(): void
    {
        if (Schema::hasTable('juicio_instancias')) {
            Schema::dropIfExists('juicio_instancia_funcionario');
            Schema::dropIfExists('juicio_instancias');
        }

        foreach ([
            'actividades',
            'audiencias',
            'documentos',
            'tareas',
            'juicio_historial_estados',
            'juicio_user',
            'pagos_juicios',
        ] as $tabla) {
            if (Schema::hasTable($tabla) && Schema::hasColumn($tabla, 'juicio_instancia_id')) {
                Schema::table($tabla, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('juicio_instancia_id');
                });
            }
        }

        if (Schema::hasTable('juicios') && Schema::hasColumn('juicios', 'numero_expediente_fiscal')) {
            Schema::table('juicios', function (Blueprint $table) {
                $table->dropColumn('numero_expediente_fiscal');
            });
        }

        if (Schema::hasTable('fase')) {
            Schema::table('fase', function (Blueprint $table) {
                foreach (['tipo_accion_id', 'tipo_instancia_id', 'orden', 'institucion_activa'] as $columna) {
                    if (Schema::hasColumn('fase', $columna)) {
                        if (in_array($columna, ['tipo_accion_id', 'tipo_instancia_id'], true)) {
                            $table->dropConstrainedForeignId($columna);
                        } else {
                            $table->dropColumn($columna);
                        }
                    }
                }
            });
        }

        if (Schema::hasTable('procedimientos') && Schema::hasColumn('procedimientos', 'tipo_accion_id')) {
            Schema::table('procedimientos', function (Blueprint $table) {
                $table->dropConstrainedForeignId('tipo_accion_id');
            });
        }

        Schema::dropIfExists('tipos_accion');
        Schema::dropIfExists('tipos_recurso');
        Schema::dropIfExists('tipos_instancia');

        if (Schema::hasTable('dependencias') && !Schema::hasTable('unidads')) {
            Schema::rename('dependencias', 'unidads');
        }
    }

    private function agregarInstanciaACamposOperativos(): void
    {
        $tablas = [
            'actividades',
            'audiencias',
            'documentos',
            'tareas',
            'juicio_historial_estados',
            'juicio_user',
        ];

        foreach ($tablas as $tabla) {
            if (!Schema::hasTable($tabla) || Schema::hasColumn($tabla, 'juicio_instancia_id')) {
                continue;
            }

            Schema::table($tabla, function (Blueprint $table) {
                $table->foreignId('juicio_instancia_id')->nullable()->after('juicio_id')
                    ->constrained('juicio_instancias')->nullOnDelete();
            });
        }

        if (Schema::hasTable('pagos_juicios') && !Schema::hasColumn('pagos_juicios', 'juicio_instancia_id')) {
            Schema::table('pagos_juicios', function (Blueprint $table) {
                $table->foreignId('juicio_instancia_id')->nullable()->after('finanzas_juicios_id')
                    ->constrained('juicio_instancias')->nullOnDelete();
            });
        }
    }

    private function sembrarCatalogosBase(): void
    {
        $ahora = now();

        DB::table('tipos_instancia')->insertOrIgnore([
            ['codigo' => 'PREPROCESAL_FISCAL', 'nombre' => 'Investigación Previa / Fiscalía', 'orden' => 10, 'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'PRIMERA_INSTANCIA', 'nombre' => 'Primera Instancia', 'orden' => 20, 'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'SEGUNDA_INSTANCIA', 'nombre' => 'Segunda Instancia / Apelación', 'orden' => 30, 'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'CASACION', 'nombre' => 'Casación', 'orden' => 40, 'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'REVISION', 'nombre' => 'Revisión', 'orden' => 50, 'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'EJECUCION', 'nombre' => 'Ejecución', 'orden' => 60, 'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'ACCION_EXTRAORDINARIA_CC', 'nombre' => 'Acción Extraordinaria / Corte Constitucional', 'orden' => 70, 'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
        ]);

        DB::table('tipos_recurso')->insertOrIgnore([
            ['codigo' => 'APELACION', 'nombre' => 'Apelación', 'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'CASACION', 'nombre' => 'Casación', 'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'HECHO', 'nombre' => 'Recurso de Hecho', 'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'REVISION', 'nombre' => 'Recurso de Revisión', 'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
            ['codigo' => 'CONSULTA', 'nombre' => 'Consulta', 'activo' => true, 'created_at' => $ahora, 'updated_at' => $ahora],
        ]);
    }

    private function migrarDatosExistentes(): void
    {
        if (!Schema::hasTable('juicios') || !Schema::hasTable('juicio_instancias')) {
            return;
        }

        $tipoPrimeraId = DB::table('tipos_instancia')->where('codigo', 'PRIMERA_INSTANCIA')->value('id');
        if (!$tipoPrimeraId) {
            return;
        }

        $ahora = now();
        $instanciasPorJuicio = [];

        DB::table('juicios')->orderBy('id')->chunkById(100, function ($juicios) use ($tipoPrimeraId, $ahora, &$instanciasPorJuicio) {
            foreach ($juicios as $juicio) {
                $existente = DB::table('juicio_instancias')->where('juicio_id', $juicio->id)->value('id');
                if ($existente) {
                    $instanciasPorJuicio[$juicio->id] = $existente;
                    continue;
                }

                $fecha = $juicio->fecha_inicio ?: ($juicio->created_at ? substr((string) $juicio->created_at, 0, 10) : now()->toDateString());
                $instanciaId = DB::table('juicio_instancias')->insertGetId([
                    'juicio_id' => $juicio->id,
                    'secuencia' => 1,
                    'tipo_instancia_id' => $tipoPrimeraId,
                    'tipo_recurso_id' => null,
                    'recurrente' => null,
                    'dependencia_id' => $juicio->unidad_id ?? null,
                    'estado_procesal_id' => $juicio->estado_procesal_id ?? null,
                    'fecha_ingreso' => $fecha,
                    'fecha_resolucion' => null,
                    'es_actual' => true,
                    'observaciones' => 'Instancia creada por migración desde el juicio existente.',
                    'created_at' => $juicio->created_at ?: $ahora,
                    'updated_at' => $ahora,
                ]);
                $instanciasPorJuicio[$juicio->id] = $instanciaId;
            }
        });

        foreach ([
            'actividades',
            'audiencias',
            'documentos',
            'tareas',
            'juicio_historial_estados',
            'juicio_user',
        ] as $tabla) {
            if (!Schema::hasTable($tabla) || !Schema::hasColumn($tabla, 'juicio_instancia_id')) {
                continue;
            }

            foreach ($instanciasPorJuicio as $juicioId => $instanciaId) {
                DB::table($tabla)
                    ->where('juicio_id', $juicioId)
                    ->whereNull('juicio_instancia_id')
                    ->update(['juicio_instancia_id' => $instanciaId]);
            }
        }

        if (Schema::hasTable('pagos_juicios') && Schema::hasColumn('pagos_juicios', 'juicio_instancia_id')) {
            foreach ($instanciasPorJuicio as $juicioId => $instanciaId) {
                $finanzaIds = DB::table('finanzas_juicios')->where('juicio_id', $juicioId)->pluck('id');
                if ($finanzaIds->isEmpty()) {
                    continue;
                }
                DB::table('pagos_juicios')
                    ->whereIn('finanzas_juicios_id', $finanzaIds)
                    ->whereNull('juicio_instancia_id')
                    ->update(['juicio_instancia_id' => $instanciaId]);
            }
        }

        if (Schema::hasTable('juicio_funcionario') && Schema::hasTable('juicio_instancia_funcionario')) {
            $legacy = DB::table('juicio_funcionario')->get();
            foreach ($legacy as $row) {
                $instanciaId = $instanciasPorJuicio[$row->juicio_id] ?? null;
                if (!$instanciaId) {
                    continue;
                }

                $rol = trim((string) ($row->rol_en_juicio ?? 'Juez')) ?: 'Juez';
                DB::table('juicio_instancia_funcionario')->insertOrIgnore([
                    'juicio_instancia_id' => $instanciaId,
                    'funcionario_id' => $row->funcionario_id,
                    'rol' => $rol,
                    'es_ponente' => str_contains(mb_strtolower($rol), 'ponente'),
                    'fecha_desde' => null,
                    'fecha_hasta' => null,
                    'created_at' => $row->created_at ?: $ahora,
                    'updated_at' => $ahora,
                ]);
            }
        }

        if (Schema::hasTable('materias') && Schema::hasTable('tipos_accion')) {
            $penal = DB::table('materias')->whereRaw('LOWER(nombre) LIKE ?', ['%penal%'])->first();
            if ($penal) {
                try {
                    $materia = \App\Models\Materia::find($penal->id);
                    if ($materia) {
                        app(\App\Services\CatalogoPenalService::class)->asegurarParaMateria($materia);
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('[MIGRACION] No se pudo sembrar catálogo penal: ' . $e->getMessage());
                }
            }
        }
    }
};
