<?php

namespace App\Services;

use App\Models\Juicio;
use App\Models\JuicioHistorialEstado;
use App\Models\JuicioInstancia;
use App\Models\TipoInstancia;
use App\Models\Unidad;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class JuicioInstanciaService
{
    public function crearInicial(Juicio $juicio, array $datos): JuicioInstancia
    {
        return DB::transaction(function () use ($juicio, $datos) {
            $juicio = Juicio::whereKey($juicio->id)->lockForUpdate()->firstOrFail();

            $existente = $juicio->instancias()->where('es_actual', true)->first();
            if ($existente) {
                return $existente;
            }

            $tipo = $this->resolverTipoInstancia($datos['tipo_instancia_id'] ?? null, $datos['tipo_instancia_codigo'] ?? 'PRIMERA_INSTANCIA');
            $dependencia = $this->resolverDependencia($datos['dependencia_id'] ?? null, $tipo, false);

            $secuencia = ((int) $juicio->instancias()->max('secuencia')) + 1;

            $instancia = JuicioInstancia::create([
                'juicio_id' => $juicio->id,
                'secuencia' => $secuencia,
                'tipo_instancia_id' => $tipo->id,
                'tipo_recurso_id' => $datos['tipo_recurso_id'] ?? null,
                'recurrente' => $datos['recurrente'] ?? null,
                'dependencia_id' => $dependencia?->id,
                'estado_procesal_id' => $datos['estado_procesal_id'] ?? null,
                'fecha_ingreso' => $datos['fecha_ingreso'] ?? now()->toDateString(),
                'fecha_resolucion' => null,
                'es_actual' => true,
                'observaciones' => $datos['observaciones'] ?? null,
            ]);

            $this->sincronizarCache($juicio, $instancia);

            return $instancia;
        });
    }

    public function actualizarInstanciaActual(Juicio $juicio, array $datos): ?JuicioInstancia
    {
        return DB::transaction(function () use ($juicio, $datos) {
            $juicio = Juicio::whereKey($juicio->id)->lockForUpdate()->firstOrFail();
            $instancia = $juicio->instancias()->where('es_actual', true)->first();

            if (!$instancia) {
                if (empty($datos['dependencia_id']) && empty($datos['estado_procesal_id'])) {
                    return null;
                }

                return $this->crearInicial($juicio, $datos);
            }

            $cambios = [];
            if (!empty($datos['dependencia_id'])) {
                $cambios['dependencia_id'] = $datos['dependencia_id'];
            }
            if (!empty($datos['estado_procesal_id'])) {
                $cambios['estado_procesal_id'] = $datos['estado_procesal_id'];
            }
            if (!empty($datos['tipo_instancia_id'])) {
                $cambios['tipo_instancia_id'] = $datos['tipo_instancia_id'];
            }
            if (!empty($datos['fecha_ingreso'])) {
                $cambios['fecha_ingreso'] = $datos['fecha_ingreso'];
            }

            if ($cambios) {
                $instancia->update($cambios);
                $instancia->refresh();
                $this->sincronizarCache($juicio, $instancia);
            }

            return $instancia;
        });
    }

    public function abrirNueva(Juicio $juicio, array $datos, ?int $userId = null): JuicioInstancia
    {
        return DB::transaction(function () use ($juicio, $datos, $userId) {
            $juicio = Juicio::whereKey($juicio->id)->lockForUpdate()->firstOrFail();

            $tipo = $this->resolverTipoInstancia($datos['tipo_instancia_id'] ?? null, null, true);
            $dependencia = $this->resolverDependencia($datos['dependencia_id'] ?? null, $tipo, true);

            $actual = $juicio->instancias()->where('es_actual', true)->orderByDesc('secuencia')->first();
            if ($actual) {
                $actual->update([
                    'es_actual' => false,
                    'fecha_resolucion' => $actual->fecha_resolucion ?: ($datos['fecha_ingreso'] ?? now()->toDateString()),
                ]);
            }

            $secuencia = ((int) $juicio->instancias()->max('secuencia')) + 1;

            $instancia = JuicioInstancia::create([
                'juicio_id' => $juicio->id,
                'secuencia' => $secuencia,
                'tipo_instancia_id' => $tipo->id,
                'tipo_recurso_id' => $datos['tipo_recurso_id'] ?? null,
                'recurrente' => $datos['recurrente'] ?? null,
                'dependencia_id' => $dependencia->id,
                'estado_procesal_id' => $datos['estado_procesal_id'] ?? null,
                'fecha_ingreso' => $datos['fecha_ingreso'] ?? now()->toDateString(),
                'fecha_resolucion' => null,
                'es_actual' => true,
                'observaciones' => $datos['observaciones'] ?? null,
            ]);

            if (!empty($datos['numero_proceso_judicial']) && empty($juicio->cod_satje)) {
                $juicio->cod_satje = trim((string) $datos['numero_proceso_judicial']);
            }

            $this->sincronizarCache($juicio, $instancia);

            if ($userId) {
                JuicioHistorialEstado::create([
                    'juicio_id' => $juicio->id,
                    'juicio_instancia_id' => $instancia->id,
                    'user_id' => $userId,
                    'estado_procesal_id' => $instancia->estado_procesal_id,
                    'tipo_movimiento' => 'instancia_creada',
                    'referencia_tipo' => 'JuicioInstancia',
                    'referencia_id' => $instancia->id,
                    'descripcion' => 'Se abrió la instancia ' . $tipo->nombre
                        . ' en ' . ($dependencia->nombre ?? 'dependencia no asignada') . '.',
                ]);
            }

            return $instancia;
        });
    }

    public function cambiarEstadoActual(Juicio $juicio, $estadoId): void
    {
        $juicio = Juicio::whereKey($juicio->id)->lockForUpdate()->firstOrFail();
        $instancia = $juicio->instancias()->where('es_actual', true)->first();

        if ($instancia) {
            $instancia->update(['estado_procesal_id' => $estadoId]);
        }

        $juicio->estado_procesal_id = $estadoId;
        $juicio->saveQuietly();
    }

    private function sincronizarCache(Juicio $juicio, JuicioInstancia $instancia): void
    {
        $juicio->unidad_id = $instancia->dependencia_id;
        $juicio->estado_procesal_id = $instancia->estado_procesal_id;
        $juicio->saveQuietly();
    }

    private function resolverTipoInstancia($id, ?string $codigo, bool $obligatorio = true): TipoInstancia
    {
        $tipo = $id ? TipoInstancia::find($id) : null;
        if (!$tipo && $codigo) {
            $tipo = TipoInstancia::where('codigo', $codigo)->first();
        }

        if (!$tipo && $obligatorio) {
            throw new InvalidArgumentException('Seleccione un tipo de instancia válido.');
        }

        return $tipo ?: TipoInstancia::firstOrFail();
    }

    private function resolverDependencia($dependenciaId, TipoInstancia $tipo, bool $obligatoria = true): ?Unidad
    {
        if (!$dependenciaId) {
            if ($obligatoria) {
                throw new InvalidArgumentException('Seleccione la dependencia donde se tramita la instancia.');
            }
            return null;
        }

        $dependencia = Unidad::find($dependenciaId);
        if (!$dependencia) {
            throw new InvalidArgumentException('La dependencia seleccionada no existe.');
        }

        $permitidos = $tipo->tiposDependenciaPermitidos();
        if (!empty($permitidos) && !in_array($dependencia->tipo, $permitidos, true)) {
            throw new InvalidArgumentException('La dependencia seleccionada no corresponde al tipo de instancia.');
        }

        return $dependencia;
    }
}
