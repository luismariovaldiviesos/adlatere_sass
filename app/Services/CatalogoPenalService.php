<?php

namespace App\Services;

use App\Models\EstadoProcesal;
use App\Models\Fase;
use App\Models\Materia;
use App\Models\TipoAccion;
use App\Models\TipoInstancia;

class CatalogoPenalService
{
    public function asegurarParaMateria(Materia $materia): void
    {
        $acciones = [
            ['codigo' => 'PUBLICA', 'nombre' => 'Acción Penal Pública', 'requiere_fiscalia' => true, 'orden' => 10],
            ['codigo' => 'PRIVADA', 'nombre' => 'Acción Penal Privada', 'requiere_fiscalia' => false, 'orden' => 20],
            ['codigo' => 'CONTRAVENCION', 'nombre' => 'Contravenciones', 'requiere_fiscalia' => false, 'orden' => 30],
        ];

        $tiposAccion = [];
        $existentes = TipoAccion::where('materia_id', $materia->id)->get();
        foreach ($acciones as $accion) {
            $existente = $existentes->first(
                fn ($tipo) => TipoAccion::normalizarCodigo($tipo->codigo) === $accion['codigo']
            );

            $datos = [
                'materia_id' => $materia->id,
                'codigo' => $accion['codigo'],
                'nombre' => $accion['nombre'],
                'requiere_fiscalia' => $accion['requiere_fiscalia'],
                'orden' => $accion['orden'],
                'activo' => true,
            ];

            if ($existente) {
                $existente->update($datos);
                $tiposAccion[$accion['codigo']] = $existente->fresh();
            } else {
                $tiposAccion[$accion['codigo']] = TipoAccion::create($datos);
            }
        }

        $instancias = TipoInstancia::pluck('id', 'codigo');
        $fases = [
            [
                'nombre' => 'Investigación Previa',
                'tipo_accion' => 'PUBLICA',
                'tipo_instancia' => 'PREPROCESAL_FISCAL',
                'orden' => 10,
                'institucion_activa' => 'Fiscalía',
                'estados' => [
                    'Denuncia / Parte policial',
                    'Diligencias investigativas',
                    'Archivo fiscal',
                    'Solicitud de formulación de cargos',
                ],
            ],
            [
                'nombre' => 'Instrucción Fiscal',
                'tipo_accion' => 'PUBLICA',
                'tipo_instancia' => 'PRIMERA_INSTANCIA',
                'orden' => 20,
                'institucion_activa' => 'Fiscalía + Juez de Garantías Penales',
                'estados' => [
                    'Audiencia de formulación de cargos',
                    'Instrucción en curso',
                    'Dictamen abstentivo',
                    'Dictamen acusatorio',
                ],
            ],
            [
                'nombre' => 'Evaluación y Preparatoria de Juicio',
                'tipo_accion' => null,
                'tipo_instancia' => 'PRIMERA_INSTANCIA',
                'orden' => 30,
                'institucion_activa' => 'Unidad Judicial Penal',
                'estados' => [
                    'Presentación de querella',
                    'Audiencia preparatoria',
                    'Auto de sobreseimiento',
                    'Auto de llamamiento a juicio',
                ],
            ],
            [
                'nombre' => 'Juicio',
                'tipo_accion' => null,
                'tipo_instancia' => 'PRIMERA_INSTANCIA',
                'orden' => 40,
                'institucion_activa' => 'Tribunal de Garantías Penales',
                'estados' => [
                    'Audiencia de juzgamiento',
                    'Sentencia escrita',
                ],
            ],
            [
                'nombre' => 'Apelación',
                'tipo_accion' => null,
                'tipo_instancia' => 'SEGUNDA_INSTANCIA',
                'orden' => 50,
                'institucion_activa' => 'Sala Especializada de la Corte Provincial',
                'estados' => [
                    'Apelación en trámite',
                    'Audiencia de apelación',
                    'Resolución de apelación',
                ],
            ],
            [
                'nombre' => 'Casación',
                'tipo_accion' => null,
                'tipo_instancia' => 'CASACION',
                'orden' => 60,
                'institucion_activa' => 'Sala Especializada de la Corte Nacional',
                'estados' => [
                    'Casación en trámite',
                    'Audiencia de casación',
                    'Resolución de casación',
                ],
            ],
            [
                'nombre' => 'Revisión',
                'tipo_accion' => null,
                'tipo_instancia' => 'REVISION',
                'orden' => 70,
                'institucion_activa' => 'Sala Especializada de la Corte Nacional',
                'estados' => [
                    'Revisión en trámite',
                    'Resolución de revisión',
                ],
            ],
            [
                'nombre' => 'Ejecución',
                'tipo_accion' => null,
                'tipo_instancia' => 'EJECUCION',
                'orden' => 80,
                'institucion_activa' => 'Unidad Judicial de origen',
                'estados' => [
                    'Ejecución de sentencia',
                    'Liquidación',
                    'Cumplimiento de pena',
                ],
            ],
        ];

        foreach ($fases as $faseData) {
            $tipoAccionId = $faseData['tipo_accion']
                ? ($tiposAccion[$faseData['tipo_accion']]->id ?? null)
                : null;
            $tipoInstanciaId = $instancias[$faseData['tipo_instancia']] ?? null;

            $fase = Fase::firstOrCreate(
                ['materia_id' => $materia->id, 'nombre' => $faseData['nombre']],
                [
                    'tipo_accion_id' => $tipoAccionId,
                    'tipo_instancia_id' => $tipoInstanciaId,
                    'orden' => $faseData['orden'],
                    'institucion_activa' => $faseData['institucion_activa'],
                ]
            );

            foreach ($faseData['estados'] as $estado) {
                EstadoProcesal::firstOrCreate(
                    ['fase_id' => $fase->id, 'nombre' => $estado],
                    ['descripcion' => null]
                );
            }
        }
    }
}
