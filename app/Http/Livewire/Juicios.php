<?php

namespace App\Http\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\Juicio;
use App\Models\Asunto;
use App\Models\Materia;
use App\Models\Procedimiento;
use App\Models\EstadoProcesal;
use App\Models\Audiencia;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Iluminate\Support\Facades\Response;
use Barryvdh\DomPDF\Facade\Pdf;

class Juicios extends Component
{

 use WithPagination , WithFileUploads;


     public $action = 'Listado', $componentName = 'Juicios', $search = '', $form = false, $selected_id = 0;
    public $verArchivados = false; // filtro de archivados (solo Admin, no se resetea)
    private $pagination =10;
    protected $paginationTheme = 'tailwind';

    //variables juicios
    public $cod_satje, $numero_expediente_fiscal, $asunto_id, $estado_procesal_id, $fecha_inicio, $prioridad = 'Baja';
    public $tipo_accion_id = null;
    public $tipos_accion = [];

    // variables para todas las pestañas
       //alumno para todas las fichas
    public $juicio;
    // Propiedades para los selects
    public $provincias = [], $cantones = [], $unidades_judiciales = [];
    public $materias = [], $procedimientos = [], $asuntos = [];
    
    // Propiedades para los IDs seleccionados
    public $provincia_id, $canton_id, $unidad_id;
    public $materia_id, $procedimiento_id;

    // variables para las pesteñas
      public string $tab = 'juicio', $fecha_nacimiento;
      public $editModeLesion = false;

     // --- BÚSQUEDA Y SELECCIÓN ---
     public $showDropdown = false; // Variable mágica
    public $searchCustomer = '';
    public $customers = [];
    public $cliente_id = null;
    public $juicio_id = null;
    public $cliente_nombre = '';
    public $rol = ''; // 'actor', 'demandado' (igual que el ENUM en base)
    public $es_cliente = false; // marca cliente del despacho en este juicio
    // --- CREACIÓN RÁPIDA (QUICK CUSTOMER) ---
    public $showCreateCustomer = false;
    public $q_businame, $q_valueidenti, $q_typeidenti = 'ci', $q_address, $q_phone, $q_email;
    public $q_estado_civil, $q_profesion_ocupacion, $q_canton_id, $q_notes;
    public $q_cantones = [];
    // --- EDICIÓN DE PARTICIPANTE ---
    public $editModeSujeto = false;
    public $editModeJuicio = false;
    public $old_cliente_id;


    //propiedades para las actividades
    public $actividades = [];
    public $tipo_actividad_id, $origen = 'Interno', $fecha_actividad, $descripcion, $contenido, $nuevo_estado_id;
    public $firmante_user_id;
    public $archivo;
    public $tiene_plantilla_disponible = false;
    public $plantillas_disponibles = [];
    public $plantilla_seleccionada_id = null;
    public $editModeActividad = false, $selected_actividad_id;
    public $estados_procesales = [];


    // propiedades para las audiencias 
    public $audiencia_id = null;
    public $aud_fecha_hora, $aud_tipo_audiencia, $aud_sala_enlace;
    public $aud_estado = 'Programada', $aud_acta_resumen;
    public $editModeAudiencia = false;

 // Propiedades para Documentos
    public $doc_nombre;
    public $doc_archivo;
    public $doc_origen_tipo = 'General'; // Compatibilidad con datos anteriores
    public $search_doc = ''; // Buscador de documentos
    public $doc_tipo_documento_id;
    public $doc_estado_procesal_id;
    public $doc_descripcion;
    public $doc_vinculo_tipo = 'expediente';
    public $doc_vinculo_id = null;
    public $doc_usar_etapa_actividad = true;
    public $doc_modal = false;
    public $doc_contexto_titulo = '';
    public $doc_filtro_vinculo = 'todos';


    //propiedades de funcionarios
    public $searchFuncionario = '';
    public $funcionarios_list = [];
    public $funcionario_id = null;
    public $rol_en_juicio = '';
    public $showFuncionarioDropdown = false;

    //propiedades de abogados
    public $searchAbogado = '';
    public $abogados_list = [];
    public $abogado_id = null;
    public $showAbogadoDropdown = false;

    // creación rápida de abogados y funcionarios
    public $showQuickAbogado = false;
    public $qa_name = '', $qa_ci = '', $qa_matricula = '', $qa_phone = '', $qa_email = '', $qa_password = '', $qa_password_confirmation = '';
    public $abogado_rol_juicio = 'Abogado Patrocinador';

    public $showQuickFuncionario = false;
    public $qf_nombre = '', $qf_cargo = '', $qf_telefono = '', $qf_email = '', $qf_rol_en_juicio = '';
    public $qf_unidad_nombre = '';


    // instancias / recursos
    public $showInstanciaModal = false;
    public $inst_tipo_instancia_id, $inst_tipo_recurso_id, $inst_recurrente;
    public $inst_dependencia_id, $inst_estado_procesal_id, $inst_fecha_ingreso, $inst_numero_proceso_judicial, $inst_observaciones;
    public $inst_dependencias = [], $inst_tipos_instancia = [], $inst_tipos_recurso = [], $inst_estados = [];

    // para el roadmap de actividades
    public $historialRoadmap = [];
    public $juicioRoadmap = null;
    public $showRoadmapModal = false;

    // archivo para audiencias 
    public $aud_archivo;

    // para firmar actividades
    public $showFirmarModal = false;
    public $actividadAFirmar = null;
    public $firmaPasswordConfirm = '';
    public $firmaOrigen = 'personal';
    public $firmaModo = 'manual';
    public $firmaOpciones = [];
    public $firmaArchivoPersonal;

    public function setTab($tab)
    {
        if (in_array($tab, ['juicio', 'sujetos', 'instancias', 'actividades', 'audiencias', 'documentos', 'funcionarios', 'abogados'], true)) {
            $this->tab = $tab;
        }
    }

    public function hydrate()
    {
        foreach ([
            'provincias', 'cantones', 'unidades_judiciales', 'materias', 'procedimientos', 'asuntos',
            'estados_procesales', 'tipos_accion', 'q_cantones', 'customers', 'abogados_list',
            'funcionarios_list', 'plantillas_disponibles', 'historialRoadmap', 'actividades',
            'inst_dependencias', 'inst_estados', 'inst_tipos_instancia', 'inst_tipos_recurso',
        ] as $propiedad) {
            $valor = $this->{$propiedad};
            if ($valor instanceof \Illuminate\Support\Collection || is_array($valor)) {
                $this->{$propiedad} = collect($valor)->map(function ($item) {
                    return is_array($item) ? json_decode(json_encode($item)) : $item;
                });
            }
        }
    }

    public function mount()
    {
        $this->provincias = \App\Models\Provincia::orderBy('nombre', 'asc')->get();
        // Las materias se cargan al seleccionar la unidad judicial.
        $this->materias = [];
        $this->estados_procesales = [];
        $this->tipos_accion = \App\Models\TipoAccion::where('activo', true)->orderBy('orden')->orderBy('nombre')->get();
        $this->q_cantones = \App\Models\Canton::orderBy('nombre', 'asc')->get();
        
        if($this->selected_id > 0) {
            $this->cargarJuicioMaestro($this->selected_id, true);
        }

        $juicioId = (int) request()->query('juicio', 0);
        if ($juicioId > 0) {
            $juicio = Juicio::find($juicioId);
            if ($juicio) {
                $this->Edit($juicio);
                if ($this->juicio) {
                    $this->tab = 'actividades';
                }
            }
        }
    }

    // Admin ve todo. Abogado solo sus juicios asignados en juicio_user.
    private function esAdmin()
    {
        $u = auth()->user();
        if (!$u) return false;
        if (isset($u->profile) && $u->profile === 'Admin') return true;
        if (method_exists($u, 'hasRole') && $u->hasRole('Admin')) return true;
        return false;
    }

    private function esAsistente()
    {
        return (auth()->user()->profile ?? '') === 'Asistente';
    }

    // CARGA MAESTRA MÍNIMA: solo lo que usan carátula, sidebar, visibilidad y
    // patrocinador. Las colecciones pesadas (actividades, audiencias,
    // funcionarios, documentos, finanza) se cargan bajo demanda por pestaña
    // con loadMissing/load(). Así cada request Livewire serializa menos datos.
    // Aplica filtro de visibilidad: no-admin solo carga juicios donde es abogado asignado.
    private function cargarJuicioMaestro($id = null, $forzar = false)
    {
        $id = $id ?: $this->selected_id;
        if (!$id) return null;
        if (!$forzar && $this->juicio && $this->juicio->id == $id) {
            return $this->juicio;
        }
        $q = Juicio::with([
            'asunto.procedimiento.materia',
            'asunto.procedimiento.tipoAccion',
            'unidadJudicial.canton.provincia',
            'instanciaActual.dependencia.canton.provincia',
            'instanciaActual.tipoInstancia',
            'instanciaActual.tipoRecurso',
            'instanciaActual.estadoProcesal',
            'instanciaActual.funcionarios',
            'instancias.tipoInstancia',
            'instancias.tipoRecurso',
            'instancias.dependencia',
            'instancias.estadoProcesal',
            'instancias.funcionarios',
            'actores.canton', 'demandados.canton', 'estadoProcesal',
            'abogados', 'abogadoRepresentante',
        ]);
        if (!$this->esAdmin() && !$this->esAsistente()) {
            $uid = auth()->id();
            $q->whereHas('abogados', function ($qq) use ($uid) {
                $qq->where('user_id', $uid);
            });
        }
        $this->juicio = $q->find($id);
        return $this->juicio;
    }

    // Sujetos solo en fase de carátula: sin actuaciones de trámite ni audiencias.
    // No cuentan la nota/comprobante auto-importados al convertir una consulta
    // (siguen siendo carátula: aún no hay trámite real).
    private function juicioEnCaratula($juicioId)
    {
        $juicio = \App\Models\Juicio::find($juicioId);
        if ($juicio && ($juicio->sujetos_fijados_at || $juicio->base_confirmada_at)) return false;
        if (\App\Models\Audiencia::where('juicio_id', $juicioId)->exists()) return false;
        if (\App\Models\Documento::where('juicio_id', $juicioId)
            ->where(function ($q) {
                $q->whereNull('origen_tipo')->orWhere('origen_tipo', '!=', 'Consulta');
            })->exists()) return false;
        return !\App\Models\Actividad::where('juicio_id', $juicioId)
            ->where('descripcion', 'not like', 'Nota inicial de la consulta #%')
            ->exists();
    }

    private function exigirCaratula()
    {
        $juicio = \App\Models\Juicio::find($this->selected_id);
        if ($juicio && ($juicio->sujetos_fijados_at || $juicio->base_confirmada_at)) {
            $this->noty('La base del juicio ya fue confirmada: no se pueden modificar carátula ni sujetos procesales.', 'noty', false, 'error');
            return false;
        }
        if (!$this->juicioEnCaratula($this->selected_id)) {
            $this->noty('Este juicio ya tiene actuaciones registradas: los sujetos procesales quedaron fijados y no se pueden cambiar.', 'noty', false, 'error');
            return false;
        }
        return true;
    }

    private function juicioRequiereFiscalia($juicio): bool
    {
        $tipoAccion = optional(optional(optional($juicio->asunto)->procedimiento)->tipoAccion);
        if ($tipoAccion) {
            return (bool) $tipoAccion->requiere_fiscalia;
        }

        return optional(optional($juicio->instanciaActual)->dependencia)->tipo === 'FISCALIA';
    }

    private function caratulaCompleta($juicio)
    {
        if (!$juicio) return false;

        $numeroOk = $this->juicioRequiereFiscalia($juicio)
            ? !empty($juicio->numero_expediente_fiscal)
            : !empty($juicio->cod_satje);

        return $numeroOk
            && !empty($juicio->asunto_id)
            && !empty($juicio->estado_procesal_id)
            && !empty($juicio->fecha_inicio)
            && !empty($juicio->unidad_id)
            && !empty($juicio->prioridad);
    }

    private function tienePatrocinador($juicio)
    {
        return $juicio->abogados->filter(function ($a) {
            $rol = strtolower(trim($a->pivot->rol_en_juicio ?? ''));
            return ($a->profile ?? '') === 'Abogado'
                && str_contains($rol, 'abogado') && str_contains($rol, 'patrocinador');
        })->count() > 0;
    }

    private function sujetosCompletos($juicio)
    {
        return $juicio->actores()->exists() && $juicio->demandados()->exists();
    }

    private function faltantesBaseProcesal($juicio, $incluirCierre = true)
    {
        $faltantes = [];
        if (!$this->caratulaCompleta($juicio)) {
            $numero = $this->juicioRequiereFiscalia($juicio)
                ? 'expediente fiscal (NDD)'
                : 'número de proceso judicial/SATJE';
            $faltantes[] = 'carátula completa (' . $numero . ', asunto, estado, fecha de inicio, dependencia y prioridad)';
        }
        if (!$this->tienePatrocinador($juicio)) {
            $faltantes[] = 'abogado patrocinador';
        }
        if (!$juicio->actores()->exists()) {
            $faltantes[] = 'un actor';
        }
        if (!$juicio->demandados()->exists()) {
            $faltantes[] = 'un demandado';
        }
        if ($incluirCierre && !$juicio->sujetos_fijados_at) {
            $faltantes[] = 'confirmar la base';
        }
        return $faltantes;
    }

    private function exigirBaseProcesal()
    {
        if (!$this->selected_id) {
            $this->noty('Seleccione un juicio primero.', 'noty', false, 'error');
            return false;
        }
        $juicio = ($this->juicio && $this->juicio->id == $this->selected_id)
            ? $this->juicio
            : $this->cargarJuicioMaestro($this->selected_id, true);
        if (!$juicio) {
            $this->noty('No tiene acceso a este juicio.', 'noty', false, 'error');
            return false;
        }
        $faltantes = $this->faltantesBaseProcesal($juicio);
        if (!empty($faltantes)) {
            $this->noty('Trámite bloqueado. Complete la base del juicio. Falta: ' . implode(', ', $faltantes) . '.', 'noty', false, 'error');
            return false;
        }
        return true;
    }

    public function fijarSujetos()
    {
        if (!$this->usuarioPuedeFijarSujetos()) return;
        if (!$this->exigirCaratula()) return;
        $juicio = $this->cargarJuicioMaestro($this->selected_id, true);
        if (!$juicio) {
            $this->noty('No tiene acceso a este juicio.', 'noty', false, 'error');
            return;
        }
        $faltantes = $this->faltantesBaseProcesal($juicio, false);
        if (!empty($faltantes)) {
            $this->noty('No se puede confirmar la base. Falta: ' . implode(', ', $faltantes) . '.', 'noty', false, 'error');
            return;
        }
        \DB::transaction(function () use ($juicio) {
            $ahora = now();
            $juicio->sujetos_fijados_at = $ahora;
            $juicio->base_confirmada_at = $ahora;
            $juicio->base_confirmada_por = auth()->id();
            $juicio->save();
            \App\Models\JuicioHistorialEstado::create([
                'juicio_id'          => $juicio->id,
                'user_id'            => auth()->id(),
                'estado_procesal_id' => $juicio->estado_procesal_id,
                'tipo_movimiento'    => 'base_confirmada',
                'referencia_tipo'    => 'Juicio',
                'referencia_id'      => $juicio->id,
                'descripcion'        => 'Se confirmó la base del juicio: carátula, sujetos y patrocinador quedaron inmutables.',
            ]);
        });
        $this->juicio = $this->cargarJuicioMaestro($juicio->id, true);
        $this->noty('Base confirmada. La carátula y los sujetos procesales ya no se pueden modificar.', 'noty', false);
    }

    //criterio unico es patrocinador (vale para 1 o varios abogados)
    private function esPatrocinador($juicioId, $userId){
        return \App\Models\Juicio::where('id', $juicioId)
            ->whereHas('abogados', function($q) use ($userId){
                $q->where('user_id', $userId)
                  ->whereRaw("TRIM(LOWER(rol_en_juicio)) LIKE ?", ['%abogado%patrocinador%']);
            })->exists();
    }

       private function contarPatrocinadores($juicioId)
    {
        $j = \App\Models\Juicio::find($juicioId);
        if (!$j) return 0;
        return $j->abogados->filter(function($a) {
            return str_contains(strtolower(trim($a->pivot->rol_en_juicio ?? '')), 'abogado')
                && str_contains(strtolower(trim($a->pivot->rol_en_juicio ?? '')), 'patrocinador');
        })->count();
    }

    // Dueño operativo: patrocinador más antiguo con usuario vigente; si no hay
    // nadie asignado ni creador válido, no hay dueño posible (retorna null).
    private function duenoDelJuicio($juicioId)
    {
        $j = \App\Models\Juicio::withTrashed()->find($juicioId);
        if (!$j) return null;
        $primero = $j->abogados()
            ->whereRaw("TRIM(LOWER(juicio_user.rol_en_juicio)) LIKE ?", ['%abogado%patrocinador%'])
            ->orderBy('juicio_user.created_at', 'asc')
            ->get()->first(fn($a) => ($a->profile ?? '') === 'Abogado');
        if ($primero) return (int) $primero->id;
        $creacion = \App\Models\JuicioHistorialEstado::where('juicio_id', $juicioId)
            ->where('tipo_movimiento', 'juicio_creado')->orderBy('id', 'asc')->first();
        if ($creacion && \App\Models\User::where('id', $creacion->user_id)->exists()) {
            return (int) $creacion->user_id;
        }
        return null;
    }

        // Bloquea cualquier trámite si el juicio no tiene patrocinador. Sin consultas extra
    // cuando el juicio ya está cargado (filtra la relación en memoria).
    private function exigirPatrocinador()
    {
        if (!$this->selected_id) {
            $this->noty('Seleccione un juicio primero.', 'noty', false);
            return false;
        }
        $j = ($this->juicio && $this->juicio->id == $this->selected_id)
            ? $this->juicio
            : $this->cargarJuicioMaestro($this->selected_id, true);
        if (!$j) {
            $this->noty('No tiene acceso a este juicio.', 'noty', false);
            return false;
        }
        $n = $j->abogados->filter(function($a) {
            $rol = strtolower(trim($a->pivot->rol_en_juicio ?? ''));
            return str_contains($rol, 'abogado') && str_contains($rol, 'patrocinador');
        })->count();
        if ($n < 1) {
            $this->noty('Trámite bloqueado: el juicio no tiene abogado patrocinador. Asígnele uno en la pestaña Abogados.', 'noty', false);
            return false;
        }
        return true;
    }

    // Perfil abogado (por campo profile o rol Spatie)
    private function esAbogado($user = null)
    {
        $u = $user ?: auth()->user();
        if (!$u) return false;
        if (isset($u->profile) && $u->profile === 'Abogado') return true;
        if (method_exists($u, 'hasRole') && $u->hasRole('Abogado')) return true;
        return false;
    }

    // Solo tramita quien ES patrocinador de ESTE juicio Y tiene perfil de abogado.
    // El admin ve todo pero no tramita (salvo que tenga perfil Abogado).
    private function usuarioPuedeTramitar()
    {
        if (!$this->selected_id) {
            $this->noty('Seleccione un juicio primero.', 'noty', false);
            return false;
        }
        $j = ($this->juicio && $this->juicio->id == $this->selected_id)
            ? $this->juicio
            : $this->cargarJuicioMaestro($this->selected_id, true);
        if (!$j) {
            $this->noty('No tiene acceso a este juicio.', 'noty', false);
            return false;
        }
        if (!$this->esAbogado()) {
            $this->noty('Solo el abogado patrocinador puede tramitar en este juicio.', 'noty', false);
            return false;
        }
        $uid = auth()->id();
        $n = $j->abogados->filter(function($a) use ($uid) {
            return (int) $a->id === (int) $uid
                && ($a->profile ?? '') === 'Abogado';
        })->count();
        if ($n < 1) {
            $this->noty('Solo un abogado asignado al juicio puede tramitar en él.', 'noty', false);
            return false;
        }
        return true;
    }

    private function esPatrocinadorActual($juicio)
    {
        $uid = auth()->id();
        return $juicio->abogados->contains(function ($a) use ($uid) {
            if ((int) $a->id !== (int) $uid) return false;
            if (($a->profile ?? '') !== 'Abogado') return false;
            $rol = strtolower(trim($a->pivot->rol_en_juicio ?? ''));
            return str_contains($rol, 'abogado') && str_contains($rol, 'patrocinador');
        });
    }

    // La base (carátula/sujetos) la prepara el Admin, el patrocinador o un
    // Asistente con permisos. No habilita actividades ni firma.
    private function puedeEditarEstadoProcesal($juicio = null)
    {
        if ($this->esAdmin()) return true;
        if (!$juicio) return $this->esAbogado() || $this->esAsistente();
        return $this->esAbogado() && $this->esPatrocinadorActual($juicio);
    }

    private function puedeEditarPrioridadEnCaratula()
    {
        return $this->esAdmin();
    }

    private function puedeGestionarInstancias($juicio = null): bool
    {
        if (!$juicio) return false;
        return $this->esAdmin() || ($this->esAbogado() && $this->esPatrocinadorActual($juicio));
    }

    private function usuarioPuedeGestionarBase($notificar = true)
    {
        if (!$this->selected_id) {
            $this->noty('Seleccione un juicio primero.', 'noty', false);
            return false;
        }
        $j = ($this->juicio && $this->juicio->id == $this->selected_id)
            ? $this->juicio
            : $this->cargarJuicioMaestro($this->selected_id, true);
        if (!$j) {
            $this->noty('No tiene acceso a este juicio.', 'noty', false);
            return false;
        }
        if ($j->base_confirmada_at) {
            if ($notificar) $this->noty('La base del juicio ya fue confirmada. La carátula y los sujetos procesales son inmutables.', 'noty', false, 'error');
            return false;
        }
        if ($this->esAdmin()) return true;
        if ($this->esAbogado() && $this->esPatrocinadorActual($j)) return true;

        $u = auth()->user();
        $puedeAsistente = $u
            && ($u->profile ?? '') === 'Asistente'
            && (int) $j->created_by === (int) $u->id
            && ($u->can('actualizar_caratula')
                || $u->can('agregar_sujeto')
                || $u->can('editar_sujeto')
                || $u->can('eliminar_sujeto'));
        if ($puedeAsistente) return true;

        if ($notificar) {
            $this->noty('No tiene permiso para modificar la base de este juicio.', 'noty', false, 'error');
        }
        return false;
    }

    private function usuarioPuedeFijarSujetos($notificar = true)
    {
        if (!$this->selected_id) {
            if ($notificar) $this->noty('Seleccione un juicio primero.', 'noty', false);
            return false;
        }
        $j = ($this->juicio && $this->juicio->id == $this->selected_id)
            ? $this->juicio
            : $this->cargarJuicioMaestro($this->selected_id, true);
        if (!$j) {
            if ($notificar) $this->noty('No tiene acceso a este juicio.', 'noty', false);
            return false;
        }
        if ($j->base_confirmada_at) {
            if ($notificar) $this->noty('La base del juicio ya fue confirmada.', 'noty', false, 'error');
            return false;
        }
        if ($this->esAdmin()) return true;
        if ($this->esAbogado() && $this->esPatrocinadorActual($j)) return true;
        if ($notificar) {
            $this->noty('Solo el abogado patrocinador o un administrador puede confirmar la base del juicio.', 'noty', false, 'error');
        }
        return false;
    }

    private function usuarioPuedeGestionarPatrocinador($notificar = true)
    {
        if (!$this->selected_id) {
            if ($notificar) $this->noty('Seleccione un juicio primero.', 'noty', false);
            return false;
        }
        $j = ($this->juicio && $this->juicio->id == $this->selected_id)
            ? $this->juicio
            : $this->cargarJuicioMaestro($this->selected_id, true);
        if (!$j) {
            if ($notificar) $this->noty('No tiene acceso a este juicio.', 'noty', false);
            return false;
        }
        if ($this->esAdmin()) return true;

        $u = auth()->user();
        if ($u && ($u->profile ?? '') === 'Asistente'
            && (int) $j->created_by === (int) $u->id
            && !$j->base_confirmada_at) {
            return true;
        }
        if ($notificar) {
            $this->noty('Solo el Administrador puede cambiar el patrocinador. El Asistente solo puede hacerlo mientras la base esté en borrador.', 'noty', false, 'error');
        }
        return false;
    }

    private function puedeTramitarActual($juicio)
    {
        if (!$juicio || !$this->esAbogado()) return false;

        return $juicio->abogados->contains(function($a) {
            return (int) $a->id === (int) auth()->id()
                && ($a->profile ?? '') === 'Abogado';
        });
    }

    // buscador dinamico para sujetos procesales
    public function updatedSearchCustomer($value){

     $this->cliente_id = null; // Reiniciar selección al teclear
    $this->showDropdown = true; // Forzar que se ABRA

        if(strlen($value) > 0){
            $this->customers =  \App\Models\Customer::where('businame','like',"%{$value}%")
            ->orWhere('valueidenti', 'like', "%{$value}%")
            ->orderBy('businame', 'asc')->limit(5)->get();
        } else{ $this->customers = []; }

    }

    // 2. Al dar clic en la lista flotante
    public function selectCustomer($id, $name)
    {
        $this->cliente_id = $id;
        $this->cliente_nombre = $name;
        $this->searchCustomer = $name; // Deja el nombre en el input
        $this->customers = []; // Cierra la lista flotante
         $this->showDropdown = false; // FORZAR QUE SE CIERRE LA CAJA
    }

    private function requiereFiscaliaSeleccionada(): bool
    {
        if (!$this->tipo_accion_id) {
            return false;
        }

        $accion = \App\Models\TipoAccion::find($this->tipo_accion_id);
        return $accion ? $accion->requiereFiscaliaEfectivo() : false;
    }

    private function tipoInstanciaParaFormulario(): ?int
    {
        if ($this->juicio && $this->juicio->instanciaActual) {
            return $this->juicio->instanciaActual->tipo_instancia_id;
        }

        $codigo = $this->requiereFiscaliaSeleccionada() ? 'PREPROCESAL_FISCAL' : 'PRIMERA_INSTANCIA';
        return optional(\App\Models\TipoInstancia::where('codigo', $codigo)->first())->id;
    }

    private function cargarDependenciasPorCanton($cantonId): void
    {
        if (!$cantonId) {
            $this->unidades_judiciales = [];
            return;
        }

        $query = \App\Models\Unidad::where('canton_id', $cantonId)->where('activo', true);

        if ($this->requiereFiscaliaSeleccionada()) {
            $query->where('tipo', 'FISCALIA');
        } else {
            $query->whereIn('tipo', ['UNIDAD_JUDICIAL', 'TRIBUNAL_DISTRITAL']);
        }

        $this->unidades_judiciales = $query->orderBy('tipo')->orderBy('nombre', 'asc')->get();
    }

    private function cargarMateriasPorDependencia($dependenciaId): array
    {
        if (!$dependenciaId) {
            return [];
        }

        $dependencia = \App\Models\Unidad::find($dependenciaId);
        if (!$dependencia) {
            return [];
        }

        if ($dependencia->tipo === 'FISCALIA') {
            if ($this->tipo_accion_id) {
                $accion = \App\Models\TipoAccion::find($this->tipo_accion_id);
                if ($accion && $accion->materia_id) {
                    return Materia::whereKey($accion->materia_id)->orderBy('nombre')->get()->all();
                }
            }

            return Materia::whereHas('tiposAccion', fn ($q) => $q->where('activo', true))
                ->orderBy('nombre', 'asc')
                ->get()
                ->all();
        }

        return Materia::whereHas('unidades', fn ($q) => $q->where('dependencias.id', $dependenciaId))
            ->orderBy('nombre', 'asc')
            ->get()
            ->all();
    }

    private function cargarProcedimientosPorMateria($materiaId, $tipoAccionId = null): void
    {
        if (!$materiaId) {
            $this->procedimientos = [];
            return;
        }

        $query = Procedimiento::where('materia_id', $materiaId);
        if ($tipoAccionId) {
            $query->where('tipo_accion_id', $tipoAccionId);
        }

        $this->procedimientos = $query->orderBy('nombre', 'asc')->get();
    }

    private function cargarEstadosProcesales($materiaId, $tipoAccionId = null, $tipoInstanciaId = null): void
    {
        if (!$materiaId) {
            $this->estados_procesales = [];
            return;
        }

        $this->estados_procesales = EstadoProcesal::whereHas('fase', function ($q) use ($materiaId, $tipoAccionId, $tipoInstanciaId) {
            $q->where('materia_id', $materiaId);
            if ($tipoAccionId) {
                $q->where(function ($qr) use ($tipoAccionId) {
                    $qr->whereNull('tipo_accion_id')->orWhere('tipo_accion_id', $tipoAccionId);
                });
            }
            if ($tipoInstanciaId) {
                $q->where(function ($qr) use ($tipoInstanciaId) {
                    $qr->whereNull('tipo_instancia_id')->orWhere('tipo_instancia_id', $tipoInstanciaId);
                });
            }
        })
            ->with('fase')
            ->orderBy('fase_id', 'asc')
            ->orderBy('nombre', 'asc')
            ->get();
    }

    private function limpiarDependenciaYMateria(): void
    {
        $this->materia_id = null;
        $this->procedimiento_id = null;
        $this->asunto_id = null;
        $this->procedimientos = [];
        $this->asuntos = [];
        $this->estado_procesal_id = null;
        $this->estados_procesales = [];
        $this->funcionario_id = null;
        $this->searchFuncionario = '';
        $this->funcionarios_list = [];
    }

    public function updatedProvinciaId($value)
    {
        $this->cantones = \App\Models\Canton::where('provincia_id', $value)->orderBy('nombre', 'asc')->get();
        $this->canton_id = null;
        $this->unidad_id = null;
        $this->unidades_judiciales = [];
        $this->limpiarDependenciaYMateria();
        $this->materias = [];
    }

    public function updatedCantonId($value)
    {
        $this->cargarDependenciasPorCanton($value);
        $this->unidad_id = null;
        $this->materias = [];
        $this->limpiarDependenciaYMateria();
    }

    public function updatedTipoAccionId($value)
    {
        $this->tipo_accion_id = $value ?: null;
        $this->unidad_id = null;
        $this->materias = [];
        $this->limpiarDependenciaYMateria();

        if ($this->canton_id) {
            $this->cargarDependenciasPorCanton($this->canton_id);
        }

        if ($this->tipo_accion_id) {
            $accion = \App\Models\TipoAccion::find($this->tipo_accion_id);
            if ($accion) {
                $this->materia_id = $accion->materia_id;
                $this->materias = $this->materia_id
                    ? Materia::whereKey($this->materia_id)->get()
                    : collect();
                $this->cargarProcedimientosPorMateria($this->materia_id, $this->tipo_accion_id);
                $this->cargarEstadosProcesales($this->materia_id, $this->tipo_accion_id, $this->tipoInstanciaParaFormulario());
            }
        }
    }

    public function updatedUnidadId($value)
    {
        $this->materias = collect($this->cargarMateriasPorDependencia($value));
        $this->limpiarDependenciaYMateria();

        if ($this->tipo_accion_id) {
            $accion = \App\Models\TipoAccion::find($this->tipo_accion_id);
            if ($accion) {
                $this->materia_id = $accion->materia_id;
                $this->cargarProcedimientosPorMateria($this->materia_id, $this->tipo_accion_id);
                $this->cargarEstadosProcesales($this->materia_id, $this->tipo_accion_id, $this->tipoInstanciaParaFormulario());
            }
        }
    }

    // para actualizar materia buscamos los procedimientos relacionados
    public function updatedMateriaId($value)
    {
        if ($this->tipo_accion_id) {
            $accion = \App\Models\TipoAccion::find($this->tipo_accion_id);
            if ($accion && (int) $accion->materia_id !== (int) $value) {
                $this->tipo_accion_id = null;
                $this->unidad_id = null;
                if ($this->canton_id) {
                    $this->cargarDependenciasPorCanton($this->canton_id);
                }
            }
        }

        $this->cargarProcedimientosPorMateria($value, $this->tipo_accion_id);
        $this->cargarEstadosProcesales($value, $this->tipo_accion_id, $this->tipoInstanciaParaFormulario());
        $this->estado_procesal_id = null;

        //reseteamos los hijos para que no queden huerfanos
        $this->procedimiento_id = null;
        $this->asunto_id = null;
        $this->asuntos = [];
    }

    //al cambiar de procedimiento buscamos los asuntos relacionados
    public function updatedProcedimientoId($value)
    {
        $this->asuntos = Asunto::where('procedimiento_id', $value)->orderBy('nombre', 'asc')->get();
        //reseteamos los hijos para que no queden huerfanos
        $this->asunto_id = null;
    }


    public function render()
    {
        $base = $this->verArchivados ? Juicio::onlyTrashed() : Juicio::query();
        $info = $base->with('asunto.procedimiento.materia', 'asunto.procedimiento.tipoAccion', 'abogados', 'clientes', 'estadoProcesal', 'instanciaActual.dependencia', 'instanciaActual.tipoInstancia', 'finanza') // Carga la relación automáticamente
            ->withCount(['actividades', 'audiencias', 'documentos', 'pagos']); // conteos para Eliminar/Archivar (van en la misma consulta)
        // Visibilidad: admin todo, abogado solo sus juicios asignados
        if (!$this->esAdmin() && !$this->esAsistente()) {
            $uid = auth()->id();
            $info->whereHas('abogados', function ($q) use ($uid) {
                $q->where('user_id', $uid);
            });
        }
        // Sin texto no se filtra (evita LIKE '%%' + EXISTS que barren tablas sin índice)
        if (trim($this->search) !== '') {
                $info = $info->where(function($q) {
                    $q->where('cod_satje', 'like', "%{$this->search}%")
                      ->orWhere('numero_expediente_fiscal', 'like', "%{$this->search}%")
                      ->orWhereHas('asunto', function($query) { // Permite buscar también por el nombre del asunto
                          $query->where('nombre', 'like', "%{$this->search}%");
                      })
                      ->orWhereHas('participantes', function($query) { // Nombre o CI del cliente/sujeto
                          $query->where('businame', 'like', "%{$this->search}%")
                                ->orWhere('valueidenti', 'like', "%{$this->search}%");
                      })
                      ->orWhereHas('abogados', function($query) { // Nombre o CI del abogado asignado
                          $query->where('name', 'like', "%{$this->search}%")
                                ->orWhere('ci', 'like', "%{$this->search}%");
                      });
                });
        }
        $info = $info->orderBy('id', 'desc') // Los juicios más nuevos primero
            ->paginate($this->pagination);

        $faltantesBase = ($this->form && $this->juicio)
            ? $this->faltantesBaseProcesal($this->juicio)
            : [];
        $puedeFijarSujetos = ($this->form && $this->juicio)
            ? $this->usuarioPuedeFijarSujetos(false)
            : false;
        $puedeTramitar = ($this->form && $this->juicio)
            ? $this->puedeTramitarActual($this->juicio)
            : false;
        $puedeGestionarPatrocinador = ($this->form && $this->juicio)
            ? $this->usuarioPuedeGestionarPatrocinador(false)
            : false;
        $puedeEditarBase = $this->form
            ? (!$this->juicio || $this->usuarioPuedeGestionarBase(false))
            : false;
        $puedeEditarEstadoProcesal = $this->form
            ? $this->puedeEditarEstadoProcesal($this->juicio)
            : false;
        $puedeEditarPrioridadCaratula = $this->form
            ? $this->puedeEditarPrioridadEnCaratula()
            : false;
        $puedeGestionarInstancias = ($this->form && $this->juicio)
            ? $this->puedeGestionarInstancias($this->juicio)
            : false;

        $docTipos = $this->form
            ? \App\Models\TipoDocumento::activos()->get()
            : collect();

        $docActividades = collect();
        $docAudiencias = collect();
        $docConsultas = collect();
        $documentosContexto = collect();

        if ($this->form && $this->juicio) {
            $this->juicio->loadMissing([
                'documentos.tipoDocumento',
                'documentos.estadoProcesal.fase',
                'documentos.vinculos.vinculable',
                'actividades.documentos',
                'audiencias.documentos',
            ]);

            if ($this->doc_vinculo_tipo === 'actividad') {
                $docActividades = \App\Models\Actividad::with('tipoActividad')
                    ->where('juicio_id', $this->selected_id)
                    ->orderByDesc('fecha_actividad')
                    ->get();
            } elseif ($this->doc_vinculo_tipo === 'audiencia') {
                $docAudiencias = \App\Models\Audiencia::where('juicio_id', $this->selected_id)
                    ->orderByDesc('fecha_hora')
                    ->get();
            } elseif ($this->doc_vinculo_tipo === 'consulta') {
                $docConsultas = \App\Models\Consulta::where('juicio_id', $this->selected_id)
                    ->orderByDesc('id')
                    ->get();
            }

            if ($this->doc_modal && $this->doc_vinculo_id) {
                $documentosContexto = $this->juicio->documentos
                    ->filter(function ($documento) {
                        return $documento->vinculos->contains(function ($vinculo) {
                            return $vinculo->vinculable_type === $this->doc_vinculo_tipo
                                && (int) $vinculo->vinculable_id === (int) $this->doc_vinculo_id;
                        });
                    })
                    ->sortByDesc('created_at')
                    ->values();
            }
        }

        return view('livewire.juicios.component', [
            'juicios' => $info,
            'faltantesBase' => $faltantesBase,
            'puedeFijarSujetos' => $puedeFijarSujetos,
            'puedeTramitar' => $puedeTramitar,
            'puedeGestionarPatrocinador' => $puedeGestionarPatrocinador,
            'puedeEditarBase' => $puedeEditarBase,
            'puedeEditarEstadoProcesal' => $puedeEditarEstadoProcesal,
            'puedeEditarPrioridadCaratula' => $puedeEditarPrioridadCaratula,
            'puedeGestionarInstancias' => $puedeGestionarInstancias,
            'docTipos' => $docTipos,
            'docActividades' => $docActividades,
            'docAudiencias' => $docAudiencias,
            'docConsultas' => $docConsultas,
            'documentosContexto' => $documentosContexto,
           // 'tipos_actividades' => \App\Models\TipoActividad::orderBy('nombre', 'asc')->get(),
           'tipos_actividades' => $this->form ? \App\Models\TipoActividad::orderBy('nombre','asc')->get() : [],
           //'lista_actividadades' => \App\Models\Actividad::orderBy('fecha_actividad', 'desc')->get(),
            'puedeEntrar' => auth()->user()->can('menu_juicios'),
        ])->layout('layouts.theme.app');
    }



    public function noty($msg, $eventName = 'noty', $reset = true, $action =""){
        // El 4to parámetro también acepta el tipo de aviso ('success','error','warning','info')
        $type = in_array($action, ['success', 'error', 'warning', 'info']) ? $action : 'success';
        $this->dispatchBrowserEvent($eventName, ['msg'=>$msg, 'type' => $type, 'action' => $action ]);
        if($reset) $this->resetUI();
    }

       public function  addNew()
    {
        if (auth()->user()->cannot('agregar_juicio')) return;
        if (!app(\App\Services\CatalogoProcesalService::class)->completo()) {
            $this->noty(\App\Services\CatalogoProcesalService::MENSAJE_VACIO, 'noty', false, 'error');
            return;
        }
        $this->resetUI();
        $this->editModeJuicio = false;
        $this->form = true;
        $this->action = 'Agregar';
    }

      public  function  CloseModal()
    {
        $this->resetUI();
        $this->noty(null, 'close-modal');
    }

      // Volver al listado principal (el CloseModal no cerraba el form)
      public function volverListado()
    {
        \Log::info('VOLVER CLICK', ['user' => auth()->id(), 'selected' => $this->selected_id]);
        $this->resetUI();
        $this->form = false;
        $this->selected_id = 0;
        $this->juicio = null; // aligera el render del listado
        $this->tab = 'juicio';
        $this->action = 'Listado';
    }

        public function resetUI()
    {
        $this->resetPage();
        $this->resetValidation();
        $this->reset('cod_satje','numero_expediente_fiscal','tipo_accion_id','asunto_id','unidad_id','provincia_id','canton_id','materia_id',
        'procedimiento_id','estado_procesal_id','fecha_inicio','prioridad','selected_id','search',
        'doc_nombre','doc_descripcion','doc_archivo','doc_tipo_documento_id','doc_estado_procesal_id','doc_vinculo_id',
        'doc_usar_etapa_actividad','doc_modal','doc_contexto_titulo', 'showInstanciaModal',
        'inst_tipo_instancia_id','inst_tipo_recurso_id','inst_recurrente','inst_dependencia_id',
        'inst_estado_procesal_id','inst_fecha_ingreso','inst_numero_proceso_judicial','inst_observaciones');
        $this->doc_vinculo_tipo = 'expediente';
        $this->doc_usar_etapa_actividad = true;
        $this->cantones = [];
        $this->unidades_judiciales = [];
        $this->materias = [];
        $this->procedimientos = [];
        $this->asuntos = [];
        $this->estados_procesales = [];
        $this->inst_dependencias = [];
        $this->inst_estados = [];
        $this->inst_tipos_recurso = [];
        $this->tipos_accion = \App\Models\TipoAccion::where('activo', true)->orderBy('orden')->orderBy('nombre')->get();
    }

       public function saveJuicio(){
        $eraNuevo = !$this->selected_id;
        $juicioActual = $eraNuevo ? null : Juicio::find($this->selected_id);

        if (!$eraNuevo && !$juicioActual) {
            $this->noty('El juicio ya no existe.', 'noty', false, 'error');
            return;
        }

        $puedeBase = $eraNuevo
            ? auth()->user()->can('agregar_juicio')
            : $this->usuarioPuedeGestionarBase(false);
        $puedeEstado = $this->puedeEditarEstadoProcesal($juicioActual);
        $puedePrioridad = $this->puedeEditarPrioridadEnCaratula();

        if (!$eraNuevo && !$puedeBase && !$puedeEstado && !$puedePrioridad) {
            $this->noty('No tiene permiso para modificar la carátula de este juicio.', 'noty', false, 'error');
            return;
        }

        if ($eraNuevo && !$puedeBase) {
            $this->noty('No tiene permiso para registrar juicios.', 'noty', false, 'error');
            return;
        }

        if (!$eraNuevo && $juicioActual && $juicioActual->base_confirmada_at) {
            $this->guardarCambiosCaratulaBloqueada($juicioActual, $puedeEstado, $puedePrioridad);
            return;
        }
        $accion = $this->tipo_accion_id ? \App\Models\TipoAccion::find($this->tipo_accion_id) : null;
        $requiereFiscalia = $accion ? $accion->requiereFiscaliaEfectivo() : false;

        if ($accion && !$this->materia_id) {
            $this->materia_id = $accion->materia_id;
        }

        $materiaTieneAcciones = $this->materia_id
            && \App\Models\TipoAccion::where('materia_id', $this->materia_id)->where('activo', true)->exists();
        $esFiscalia = $this->unidad_id
            && \App\Models\Unidad::whereKey($this->unidad_id)->where('tipo', 'FISCALIA')->exists();
        $tipoInstanciaFase = $juicioActual?->instanciaActual?->tipo_instancia_id
            ?: optional(\App\Models\TipoInstancia::where('codigo', $requiereFiscalia ? 'PREPROCESAL_FISCAL' : 'PRIMERA_INSTANCIA')->first())->id;

        $reglas = Juicio::rules($this->selected_id, $requiereFiscalia);
        $reglas = array_merge($reglas, [
            'provincia_id' => 'required|exists:provincias,id',
            'canton_id' => ['required', Rule::exists('cantones', 'id')->where('provincia_id', $this->provincia_id)],
            'tipo_accion_id' => [
                $materiaTieneAcciones ? 'required' : 'nullable',
                Rule::exists('tipos_accion', 'id')->where('materia_id', $this->materia_id),
            ],
            'unidad_id' => [
                'required',
                Rule::exists('dependencias', 'id')->where(function ($query) use ($requiereFiscalia) {
                    $query->where('canton_id', $this->canton_id)->where('activo', true);
                    if ($requiereFiscalia) {
                        $query->where('tipo', 'FISCALIA');
                    } else {
                        $query->whereIn('tipo', ['UNIDAD_JUDICIAL', 'TRIBUNAL_DISTRITAL']);
                    }
                }),
            ],
            'materia_id' => ['required', Rule::exists('materias', 'id')],
            'procedimiento_id' => ['required'],
            'asunto_id' => ['required', Rule::exists('asuntos', 'id')->where('procedimiento_id', $this->procedimiento_id)],
            'estado_procesal_id' => [
                'required',
                Rule::exists('estados_procesales', 'id')->whereIn(
                    'fase_id',
                    \App\Models\Fase::where('materia_id', $this->materia_id)
                        ->when($this->tipo_accion_id, function ($q) {
                            $q->where(function ($qr) {
                                $qr->whereNull('tipo_accion_id')->orWhere('tipo_accion_id', $this->tipo_accion_id);
                            });
                        })
                        ->when($tipoInstanciaFase, function ($q) use ($tipoInstanciaFase) {
                            $q->where(function ($qr) use ($tipoInstanciaFase) {
                                $qr->whereNull('tipo_instancia_id')->orWhere('tipo_instancia_id', $tipoInstanciaFase);
                            });
                        })
                        ->pluck('id')
                ),
            ],
        ]);

        if (!$esFiscalia) {
            $reglas['materia_id'][] = Rule::exists('materia_unidad', 'materia_id')->where('unidad_id', $this->unidad_id);
        }

        $reglas['materia_id'][] = function ($attribute, $value, $fail) use ($accion) {
            if ($accion && (int) $value !== (int) $accion->materia_id) {
                $fail('La materia seleccionada no corresponde al tipo de acción.');
            }
        };

        $procRule = Rule::exists('procedimientos', 'id')->where('materia_id', $this->materia_id);
        if ($this->tipo_accion_id) {
            $procRule->where('tipo_accion_id', $this->tipo_accion_id);
        }
        $reglas['procedimiento_id'][] = $procRule;

        $this->validate($reglas, array_merge(Juicio::messages(), [
            'provincia_id.required' => 'Seleccione la provincia.',
            'canton_id.required' => 'Seleccione el cantón.',
            'canton_id.exists' => 'El cantón no pertenece a la provincia seleccionada.',
            'unidad_id.required' => 'Seleccione la dependencia inicial.',
            'unidad_id.exists' => 'La dependencia no pertenece al cantón o no corresponde al tipo de acción.',
            'materia_id.required' => 'Seleccione la materia.',
            'procedimiento_id.required' => 'Seleccione el procedimiento.',
            'procedimiento_id.exists' => 'El procedimiento no pertenece a la materia o al tipo de acción seleccionado.',
            'asunto_id.exists' => 'El asunto no pertenece al procedimiento seleccionado.',
            'estado_procesal_id.exists' => 'El estado procesal no corresponde a la materia o acción seleccionada.',
            'tipo_accion_id.required' => 'Seleccione el tipo de acción para esta materia.',
        ]));
        $idAb = null;
        if ($eraNuevo) {
            if ($this->esAdmin()) {
                $idAb = $this->abogado_id ?: null;
            } elseif ($this->esAbogado()) {
                $idAb = auth()->id();
            } else {
                $idAb = $this->abogado_id ?: null;
            }

            if ($idAb && !\App\Models\User::whereKey($idAb)->where('profile', 'Abogado')->exists()) {
                $this->noty('Seleccione un abogado patrocinador válido.', 'noty', false, 'error');
                return;
            }


        }

        $estadoSeguro = $puedeEstado
            ? $this->estado_procesal_id
            : ($juicioActual->estado_procesal_id ?? $this->estado_procesal_id);
        $prioridadSegura = $puedePrioridad
            ? ($this->prioridad ?? 'Baja')
            : ($juicioActual->prioridad ?? 'Baja');

        $datosJuicio = [
            'cod_satje' => trim((string) $this->cod_satje) ?: null,
            'numero_expediente_fiscal' => trim((string) $this->numero_expediente_fiscal) ?: null,
            'asunto_id' => $this->asunto_id,
            'unidad_id' => $this->unidad_id,
            'estado_procesal_id' => $estadoSeguro,
            'fecha_inicio' => $this->fecha_inicio,
            'prioridad' => $prioridadSegura,
        ];
        if ($eraNuevo) {
            $datosJuicio['created_by'] = auth()->id();
        }

        $juicio = Juicio::updateOrCreate(['id' => $this->selected_id], $datosJuicio);

        $instanciaService = app(\App\Services\JuicioInstanciaService::class);
        if ($eraNuevo) {
            $instancia = $instanciaService->crearInicial($juicio, [
                'tipo_instancia_codigo' => $requiereFiscalia ? 'PREPROCESAL_FISCAL' : 'PRIMERA_INSTANCIA',
                'dependencia_id' => $this->unidad_id,
                'estado_procesal_id' => $estadoSeguro,
                'fecha_ingreso' => $this->fecha_inicio,
            ]);
        } else {
            $datosInstancia = [
                'dependencia_id' => $this->unidad_id,
                'estado_procesal_id' => $estadoSeguro,
            ];
            if ($juicio->instancias()->count() <= 1) {
                $nuevoTipo = \App\Models\TipoInstancia::porCodigo($requiereFiscalia ? 'PREPROCESAL_FISCAL' : 'PRIMERA_INSTANCIA');
                if ($nuevoTipo) {
                    $datosInstancia['tipo_instancia_id'] = $nuevoTipo->id;
                }
            }
            $instancia = $instanciaService->actualizarInstanciaActual($juicio, $datosInstancia);
        }

        $juicio->refresh();
        $juicio->load('instanciaActual');
        $instanciaId = $instancia?->id ?: $juicio->instanciaActual?->id;

        // Al crear: el patrocinador es el abogado elegido o el propio creador
        // solo si es Abogado. Un Asistente guarda la carátula como borrador.
        if ($eraNuevo) {
            if ($idAb && !$juicio->abogados()->where('user_id', $idAb)->exists()) {
                $juicio->abogados()->attach($idAb, ['rol_en_juicio' => 'Abogado Patrocinador', 'juicio_instancia_id' => $instanciaId]);
                $juicio->abogado_representante_id = $idAb;
                $juicio->saveQuietly();
                \App\Services\Notificador::enviar(\App\Services\Notificador::sinActor([$idAb]), \App\Services\Notificador::payload(
                    'Caso asignado',
                    'Se te asignó el caso ' . ($juicio->cod_satje ?: '#' . $juicio->id) . '.',
                    '/juicios',
                    'juicio',
                    'fas fa-gavel',
                    'info',
                    'juicio',
                    $juicio->id
                ), "juicio:{$juicio->id}:asignado:{$idAb}");

                $nombreAbogado = \App\Models\User::find($idAb)->name ?? 'un abogado';
                \App\Services\Notificador::enviar(
                    \App\Services\Notificador::sinActor(\App\Services\Notificador::admins()),
                    \App\Services\Notificador::payload(
                        'Caso asignado a abogado',
                        'Se asignó el caso ' . ($juicio->cod_satje ?: '#' . $juicio->id) . " a {$nombreAbogado}.",
                        '/juicios',
                        'juicio',
                        'fas fa-gavel',
                        'info',
                        'juicio',
                        $juicio->id
                    ),
                    "juicio:{$juicio->id}:asignado_admin:{$idAb}"
                );

                \App\Models\JuicioHistorialEstado::create([
                    'juicio_id'          => $juicio->id,
                    'juicio_instancia_id' => $instanciaId,
                    'user_id'            => auth()->id(),
                    'estado_procesal_id' => $juicio->estado_procesal_id,
                    'tipo_movimiento'    => 'abogado_asignado',
                    'referencia_tipo'    => 'User',
                    'referencia_id'      => $idAb,
                    'descripcion'        => 'Se asignó el abogado patrocinador inicial del juicio.',
                ]);
            }
        }
        
        $this->selected_id = $juicio->id;
        $this->cargarJuicioMaestro($juicio->id, true);
        
        
        //historial de auditoría
        \App\Models\JuicioHistorialEstado::create([
            'juicio_id'          => $juicio->id,
            'juicio_instancia_id' => $instanciaId,
            'user_id'            => auth()->id(),
            'estado_procesal_id' => $juicio->estado_procesal_id,
            'tipo_movimiento'    => $this->editModeJuicio ? 'juicio_actualizado' : 'juicio_creado',
            'referencia_tipo'    => 'Juicio',
            'referencia_id'      => $juicio->id,
            'descripcion'        => $this->editModeJuicio ? 'Se actualizaron los datos generales del juicio' : 'Se registró el juicio en el sistema',
        ]);
        // Mensaje dinámico según el modo
        // RE-HIDRATAR las propiedades para que la vista las vea actualizadas
        $this->sincronizarCamposDesdeJuicio($juicio);

         $this->editModeJuicio = true;

        $mensaje = $eraNuevo
            ? ($idAb ? 'Juicio registrado' : 'Carátula guardada como borrador. Falta asignar un abogado patrocinador.')
            : 'Juicio actualizado';
        $this->noty($mensaje, 'noty', false);
        // Si era nuevo, ahora pasamos a modo edición por si quiere seguir editando la carátula
       
        //$this->tab = 'ficha'; // avanzar a Ficha
    }

    private function sincronizarCamposDesdeJuicio(Juicio $juicio): void
    {
        $juicio->loadMissing([
            'asunto.procedimiento.tipoAccion',
            'unidadJudicial.canton.provincia',
            'instanciaActual.dependencia.canton.provincia',
            'instanciaActual.estadoProcesal',
        ]);

        $instancia = $juicio->instanciaActual;
        $dependencia = $instancia?->dependencia ?: $juicio->unidadJudicial;
        $dependenciaId = $instancia?->dependencia_id ?: $juicio->unidad_id;

        $this->cod_satje = $juicio->cod_satje;
        $this->numero_expediente_fiscal = $juicio->numero_expediente_fiscal;
        $this->fecha_inicio = $juicio->fecha_inicio ? \Carbon\Carbon::parse($juicio->fecha_inicio)->format('Y-m-d') : null;
        $this->prioridad = $juicio->prioridad;
        $this->estado_procesal_id = $instancia?->estado_procesal_id ?: $juicio->estado_procesal_id;
        $this->unidad_id = $dependenciaId;
        $this->canton_id = $dependencia?->canton_id;
        $this->provincia_id = $dependencia?->canton?->provincia_id;
        $this->tipos_accion = \App\Models\TipoAccion::where('activo', true)->orderBy('orden')->orderBy('nombre')->get();

        $procedimiento = optional($juicio->asunto)->procedimiento;
        $this->tipo_accion_id = $procedimiento->tipo_accion_id ?? null;
        $this->materia_id = $procedimiento->materia_id ?? null;
        $this->procedimiento_id = optional($juicio->asunto)->procedimiento_id;
        $this->asunto_id = $juicio->asunto_id;

        if ($this->provincia_id) {
            $this->cantones = \App\Models\Canton::where('provincia_id', $this->provincia_id)->orderBy('nombre', 'asc')->get();
        }
        if ($this->canton_id) {
            $this->cargarDependenciasPorCanton($this->canton_id);
        }

        $this->materias = $this->materia_id
            ? ($this->unidad_id
                ? collect($this->cargarMateriasPorDependencia($this->unidad_id))
                : Materia::whereKey($this->materia_id)->get())
            : [];
        if ($this->materia_id && $this->materias->isEmpty()) {
            $this->materias = Materia::whereKey($this->materia_id)->get();
        }

        $this->cargarProcedimientosPorMateria($this->materia_id, $this->tipo_accion_id);
        $this->cargarEstadosProcesales($this->materia_id, $this->tipo_accion_id, $this->tipoInstanciaParaFormulario());
        $this->asuntos = $this->procedimiento_id
            ? Asunto::where('procedimiento_id', $this->procedimiento_id)->orderBy('nombre', 'asc')->get()
            : [];
    }

    private function guardarCambiosCaratulaBloqueada($juicio, $puedeEstado, $puedePrioridad)
    {
        $reglas = [];
        if ($puedeEstado) {
            $materiaId = $this->materia_id ?: ($juicio->asunto->procedimiento->materia_id ?? null);
            $tipoAccionId = $this->tipo_accion_id ?: optional(optional($juicio->asunto)->procedimiento)->tipo_accion_id;
            $tipoInstanciaId = $juicio->instanciaActual?->tipo_instancia_id;
            $reglas['estado_procesal_id'] = [
                'required',
                Rule::exists('estados_procesales', 'id')->whereIn(
                    'fase_id',
                    \App\Models\Fase::where('materia_id', $materiaId)
                        ->when($tipoAccionId, function ($q) use ($tipoAccionId) {
                            $q->where(function ($qr) use ($tipoAccionId) {
                                $qr->whereNull('tipo_accion_id')->orWhere('tipo_accion_id', $tipoAccionId);
                            });
                        })
                        ->when($tipoInstanciaId, function ($q) use ($tipoInstanciaId) {
                            $q->where(function ($qr) use ($tipoInstanciaId) {
                                $qr->whereNull('tipo_instancia_id')->orWhere('tipo_instancia_id', $tipoInstanciaId);
                            });
                        })
                        ->pluck('id')
                ),
            ];
        }
        if ($puedePrioridad) {
            $reglas['prioridad'] = 'required|in:Baja,Media,Alta,Urgente';
        }

        if ($reglas) {
            $this->validate($reglas, [
                'estado_procesal_id.required' => 'Seleccione el estado procesal.',
                'estado_procesal_id.exists' => 'El estado procesal no es válido.',
                'prioridad.required' => 'Seleccione la prioridad.',
                'prioridad.in' => 'La prioridad no es válida.',
            ]);
        }

        $cambios = [];

        if ($puedeEstado && (int) $juicio->estado_procesal_id !== (int) $this->estado_procesal_id) {
            $cambios['estado_procesal_id'] = $this->estado_procesal_id;
        }
        if ($puedePrioridad && $juicio->prioridad !== $this->prioridad) {
            $cambios['prioridad'] = $this->prioridad;
        }

        if (empty($cambios)) {
            $this->noty('No hay cambios para guardar.', 'noty', false, 'error');
            return;
        }

        $juicio->update($cambios);
        $instanciaActual = $juicio->instanciaActual;
        if (isset($cambios['estado_procesal_id']) && $instanciaActual) {
            $instanciaActual->update(['estado_procesal_id' => $cambios['estado_procesal_id']]);
        }
        $juicio->load('estadoProcesal');
        $this->cargarJuicioMaestro($juicio->id, true);
        $this->estado_procesal_id = $juicio->estado_procesal_id;
        $this->prioridad = $juicio->prioridad;

        $detalles = [];
        if (isset($cambios['estado_procesal_id'])) {
            $detalles[] = 'Estado procesal: ' . ($juicio->estadoProcesal->nombre ?? $juicio->estado_procesal_id);
        }
        if (isset($cambios['prioridad'])) {
            $detalles[] = 'Prioridad: ' . $juicio->prioridad;
        }

        \App\Models\JuicioHistorialEstado::create([
            'juicio_id' => $juicio->id,
            'juicio_instancia_id' => $instanciaActual?->id,
            'user_id' => auth()->id(),
            'estado_procesal_id' => $juicio->estado_procesal_id,
            'tipo_movimiento' => 'caratula_actualizada',
            'referencia_tipo' => 'Juicio',
            'referencia_id' => $juicio->id,
            'descripcion' => 'Se actualizó la carátula en campos permitidos. ' . implode('. ', $detalles),
        ]);

        $this->noty('Carátula actualizada: ' . implode('; ', $detalles), 'noty', false);
    }

    public function addParticipante(){
        if (!$this->usuarioPuedeGestionarBase()) return;
        if (!$this->exigirCaratula()) return;
        if(!$this->selected_id || $this->selected_id <= 0){
            $this->noty( 'Debe guardar el juicio primero.', 'noty', false);
             $this->tab = 'juicio'; // volver a la pestaña de juicio para guardar primero
            return;           
        }
            if(!$this->cliente_id || $this->cliente_id <= 0){
                $this->noty( 'Seleccione un sujeto procesal válido.', 'noty', false);
                return;           
            }
    
            if(!$this->rol || !in_array($this->rol, ['actor', 'demandado'])){
                $this->noty( 'Seleccione un rol válido para el participante.', 'noty', false);
                return;
            }

        $juicio = $this->cargarJuicioMaestro();
        if (!$juicio) { $this->noty('No tiene permiso para ver este juicio.', 'noty', false); return; }
        if($juicio->participantes()->where('customer_id', $this->cliente_id)->exists()){
            $this->noty( 'Este sujeto ya es participante en el juicio.', 'noty', false);
            return;
        }
        // Conflicto de intereses: los clientes deben estar todos del mismo lado
        if ($this->es_cliente && $juicio->participantes()->wherePivot('es_cliente', true)->wherePivot('rol', '!=', $this->rol)->exists()) {
            $this->noty('Conflicto de intereses: ya hay un cliente del despacho en la contraparte.', 'noty', false, 'error');
            return;
        }
        $juicio->participantes()->attach($this->cliente_id, ['rol' => $this->rol, 'es_cliente' => (bool) $this->es_cliente]);
        if ($this->juicio) $this->juicio->load('actores', 'demandados', 'participantes');
         $this->noty('Sujeto procesal agregado con éxito.', 'noty', false);
         //historial de auditoría
         \App\Models\JuicioHistorialEstado::create([
        'juicio_id'          => $this->selected_id,
        'user_id'            => auth()->id(),
        'estado_procesal_id' => $this->estado_procesal_id,
        'tipo_movimiento'    => 'litigante_agregado',
        'referencia_tipo'    => 'Customer',
        'referencia_id'      => $this->cliente_id,
        'descripcion'        => 'Se agregó un ' . $this->rol . ' al juicio.',
    ]);
          // Limpiamos los cajones para agregar otro
        $this->reset(['cliente_id', 'searchCustomer', 'rol', 'es_cliente', 'customers']);
        $this->customers = [];

    }


    public function showCreateCustomer(){
         $this->showDropdown = false; // CIERRA INMEDIATAMENTE LA CAJA AL DAR CLIC
        $this->showCreateCustomer = true;
        $this->reset([
            'q_businame', 'q_valueidenti', 'q_address', 'q_phone', 'q_email',
            'q_estado_civil', 'q_profesion_ocupacion', 'q_canton_id', 'q_notes',
        ]);
        $this->q_typeidenti = 'ci';
         // Autocompletamos lo que estaba intentando buscar
        if(is_numeric($this->searchCustomer)) {
            $this->q_valueidenti = $this->searchCustomer;
        } else {
            $this->q_businame = $this->searchCustomer;
        }

        $this->dispatchBrowserEvent('open-modal-quick-customer');      
        
    }


    public function saveQuickCustomer(){
        //dd($this->q_businame, $this->q_valueidenti, $this->q_typeidenti, $this->q_address, $this->q_phone, $this->q_email);
        $this->validate([
            'q_businame' => 'required|min:3',
            'q_valueidenti' => 'required|unique:customers,valueidenti',
            'q_typeidenti' => 'required|in:ci,ruc,06',
            'q_email' => 'nullable|email',
            'q_estado_civil' => 'nullable|string|max:50',
            'q_profesion_ocupacion' => 'nullable|string|max:150',
            'q_canton_id' => 'nullable|exists:cantones,id',
            'q_notes' => 'nullable|string|max:250',
        ]);

        try {
        $customer = \App\Models\Customer::create([
            'businame' => $this->q_businame,
            'valueidenti' => $this->q_valueidenti,
            'typeidenti' => $this->q_typeidenti,
            'address' => $this->q_address ?: 'S/N',
            'estado_civil' => $this->q_estado_civil ?: null,
            'profesion_ocupacion' => $this->q_profesion_ocupacion ?: null,
            'canton_id' => $this->q_canton_id ?: null,
            'email' => $this->q_email ?: $this->q_valueidenti . '@adlatere.ec',
            'phone' => $this->q_phone ?: '0000000000',
            'notes' => $this->q_notes ?: 'Creado desde Juicios',
        ]);
         // Lo autoseleccionamos para el juicio
        $this->selectCustomer($customer->id, $customer->businame);
        $this->dispatchBrowserEvent('close-modal-quick-customer');
        $this->noty('Sujeto registrado y seleccionado.', 'noty', false);
        } catch (\Exception $e) {
            $this->noty('Error al crear el cliente: ' . $e->getMessage(), 'noty', false, 'error');
        }
    }


    public function Edit(Juicio $juicio){
        //dd($juicio->asunto->procedimiento->materia->nombre);
        $this->selected_id = $juicio->id;
        $this->cargarJuicioMaestro($juicio->id, true);
        if (!$this->juicio) {
            $this->noty('No tiene permiso para ver este juicio.', 'noty', false);
            $this->form = false;
            $this->selected_id = 0;
            return;
        }
        $juicio = $this->juicio;
        $this->selected_id = $juicio->id;
        $this->sincronizarCamposDesdeJuicio($juicio);
        $this->doc_estado_procesal_id = $this->estado_procesal_id;
        $this->firmante_user_id = $juicio->abogado_representante_id ?: null;
        $this->editModeJuicio = true;
         $this->action = 'Editar';       
        $this->form = true;

        if ($this->juicio && $this->juicio->base_confirmada_at
            && (auth()->user()->profile ?? '') === 'Asistente') {
            $this->tab = 'juicio';
        }
    }


    public function editParticipante($id){
        //dd($id);
        if (!$this->usuarioPuedeGestionarBase()) return;
        if (!$this->exigirCaratula()) return;
            $participante = \App\Models\Customer::find($id);
            if (!$participante) { $this->noty('Sujeto no encontrado.', 'noty', false, 'error'); return; }
            $pivotRow = $participante->juicios()->where('juicio_id', $this->selected_id)->first();
            if (!$pivotRow) { $this->noty('Ese sujeto no pertenece a este juicio.', 'noty', false, 'error'); return; }
            $pivotData = $pivotRow->pivot;
            $this->cliente_id = $participante->id;
            $this->searchCustomer = $participante->businame;
            $this->rol = $pivotData->rol;
            $this->es_cliente = (bool) ($pivotData->es_cliente ?? false);
            $this->editModeSujeto = true;
            //dd($this->cliente_id, $this->searchCustomer, $this->rol);
            $this->old_cliente_id = $participante->id;
             $this->noty('Sujeto procesal cargado para editar', 'noty', false);
    }


    public function removeParticipante($id){
        if (!$this->usuarioPuedeGestionarBase()) return;
        if (!$this->exigirCaratula()) return;
        $juicio = $this->cargarJuicioMaestro();
        if (!$juicio) { $this->noty('No tiene permiso para ver este juicio.', 'noty', false); return; }
        $juicio->participantes()->detach($id);
        if ($this->juicio) $this->juicio->load('actores', 'demandados', 'participantes');
        $this->noty('Sujeto procesal removido con éxito.', 'noty', false);
        \App\Models\JuicioHistorialEstado::create([
            'juicio_id'          => $this->selected_id,
            'user_id'            => auth()->id(),
            'estado_procesal_id' => $this->estado_procesal_id,
            'tipo_movimiento'    => 'litigante_removido',
            'referencia_tipo'    => 'Customer',
            'referencia_id'      => $id,
            'descripcion'        => 'Se removió un sujeto procesal del juicio.',
        ]);
    }

public function editParticipanteEnJuicio(){
    if (!$this->usuarioPuedeGestionarBase()) return;
    if (!$this->exigirCaratula()) return;
    $juicio = $this->cargarJuicioMaestro();
    if (!$juicio) { $this->noty('No tiene permiso para ver este juicio.', 'noty', false); return; }
    // Conflicto de intereses: al guardar no pueden quedar clientes en ambos lados (se excluye a sí mismo)
    if ($this->es_cliente && $juicio->participantes()->where('customer_id', '!=', $this->cliente_id)->wherePivot('es_cliente', true)->wherePivot('rol', '!=', $this->rol)->exists()) {
        $this->noty('Conflicto de intereses: ya hay un cliente del despacho en la contraparte.', 'noty', false, 'error');
        return;
    }
    if ($this->old_cliente_id && $this->old_cliente_id != $this->cliente_id) {
    // Si el usuario buscó a una persona diferente, quitamos al anterior y agregamos al nuevo
    $juicio->participantes()->detach($this->old_cliente_id);
    $juicio->participantes()->attach($this->cliente_id, ['rol' => $this->rol, 'es_cliente' => (bool) $this->es_cliente]);
    } else {
        // Si es la misma persona: se cambia rol y/o marca de cliente (la marca sobrevive al cambio de rol)
        $juicio->participantes()->updateExistingPivot($this->cliente_id, ['rol' => $this->rol, 'es_cliente' => (bool) $this->es_cliente]);
    }
    $this->noty('Rol del sujeto procesal actualizado con éxito.', 'noty', false);
    
    \App\Models\JuicioHistorialEstado::create([
        'juicio_id'          => $this->selected_id,
        'user_id'            => auth()->id(),
        'estado_procesal_id' => $this->estado_procesal_id,
        'tipo_movimiento'    => 'litigante_editado',
        'referencia_tipo'    => 'Customer',
        'referencia_id'      => $this->cliente_id,
        'descripcion'        => 'Se cambió el rol del sujeto procesal a ' . $this->rol,
    ]);

    // Refrescar sidebar y tabla de sujetos (participantes incluye la marca de cliente)
    if ($this->juicio) $this->juicio->load('actores', 'demandados', 'participantes');

    // Limpiamos los cajones para agregar otro
    $this->reset(['cliente_id', 'searchCustomer', 'rol', 'es_cliente', 'customers']);
    $this->editModeSujeto = false;
    $this->customers = [];
    }

   // mtodos actividades 
   public function updatedTipoActividadId($value){
    $this->tiene_plantilla_disponible = false;
    $this->plantillas_disponibles = [];
    $this->plantilla_seleccionada_id = null;
    
    // Limpiar el contenido del editor al cambiar de actividad
    $this->contenido = '';
    $this->dispatchBrowserEvent('set-actividad-editor-content', ['content' => '']);

    if($value){
        $plantillas = \App\Models\PlantillaTipoActividad::where('tipo_actividad_id', $value)->where('activo', true)->get();
        if($plantillas->count() > 0){
            $this->tiene_plantilla_disponible = true;
            $this->plantillas_disponibles = $plantillas;
            
            // Si solo hay una plantilla, la pre-seleccionamos
            if($plantillas->count() == 1){
                $this->plantilla_seleccionada_id = $plantillas->first()->id;
            }
        }
    }
   }

   private function reemplazarVariables($textoHtml) {
       $juicio = $this->cargarJuicioMaestro();
       if (!$juicio) return $textoHtml;

       $juicio->loadMissing(['actores.canton', 'demandados.canton', 'estadoProcesal.fase', 'instanciaActual.dependencia.canton.provincia', 'instanciaActual.funcionarios']);

       $funcionarios = optional($juicio->instanciaActual)->funcionarios ?? collect();
       $dependencia = optional($juicio->instanciaActual)->dependencia ?: $juicio->unidadJudicial;

       $juez = $funcionarios->first(function($f) {
           return strtolower($f->pivot->rol ?? '') === 'juez ponente'
               || strtolower($f->cargo) === 'juez';
       })?->nombre ?? '';

       $secretario = $funcionarios->first(function($f) {
           return strtolower($f->pivot->rol ?? '') === 'secretario'
               || strtolower($f->cargo) === 'secretario';
       })?->nombre ?? '';

       $todosFuncionarios = $funcionarios->map(function($f) {
           return "{$f->nombre} ({$f->pivot->rol})";
       })->implode(', ');

       $abogados = $juicio->abogados->filter(fn($a) => str_contains(strtolower(trim($a->pivot->rol_en_juicio ?? '')), 'patrocinador'));

       $variables = [
           'COD_SATJE' => $juicio->cod_satje ?? ($juicio->numero_expediente_fiscal ?? ''),
           'EXPEDIENTE_FISCAL' => $juicio->numero_expediente_fiscal ?? '',
           'FECHA_INICIO' => $juicio->fecha_inicio ? \Carbon\Carbon::parse($juicio->fecha_inicio)->format('d/m/Y') : '',
           'MATERIA' => $juicio->asunto->procedimiento->materia->nombre ?? '',
           'PROCEDIMIENTO' => $juicio->asunto->procedimiento->nombre ?? '',
           'ASUNTO' => $juicio->asunto->nombre ?? '',
           'UNIDAD_JUDICIAL' => $dependencia->nombre ?? '',
           'CIUDAD' => $dependencia->canton->nombre ?? '',
           'PROVINCIA' => $dependencia->canton->provincia->nombre ?? '',
           'ESTADO_PROCESAL' => $juicio->estadoProcesal->nombre ?? '',
           'FASE' => $juicio->estadoProcesal->fase->nombre ?? '',
           'PRIORIDAD' => $juicio->prioridad ?? '',
           'FECHA_ACTIVIDAD' => !empty($this->fecha_actividad) ? \Carbon\Carbon::parse($this->fecha_actividad)->format('d/m/Y') : '',
           'FECHA_ACTUAL' => \Carbon\Carbon::now()->translatedFormat('d \d\e F \d\e Y'),
           'ABOGADO' => $abogados->pluck('name')->implode(', '),
           'ABOGADO_IDENTIFICACION' => $abogados->pluck('ci')->implode(', '),
           'ABOGADO_CORREO' => $abogados->pluck('email')->implode(', '),
           'JUEZ' => $juez,
           'SECRETARIO' => $secretario,
           'FUNCIONARIOS' => $todosFuncionarios,
       ];

       $variables['ACTOR'] = $this->formatearValoresParte($juicio->actores->pluck('businame'));
       $variables['ACTOR_IDENTIFICACION'] = $this->formatearValoresParte($juicio->actores->pluck('valueidenti'));
       $variables['ACTOR_DIRECCION'] = $this->formatearValoresParte($juicio->actores->pluck('address'));
       $variables['ACTOR_CORREO'] = $this->formatearValoresParte($juicio->actores->pluck('email'));
       $variables['ACTOR_TELEFONO'] = $this->formatearValoresParte($juicio->actores->pluck('phone'));
       $variables['ACTOR_ESTADO_CIVIL'] = $this->formatearValoresParte($juicio->actores->pluck('estado_civil'));
       $variables['ACTOR_PROFESION_OCUPACION'] = $this->formatearValoresParte($juicio->actores->pluck('profesion_ocupacion'));
       $variables['ACTOR_CANTON'] = $this->formatearValoresParte($juicio->actores->map(fn($p) => $p->canton->nombre ?? ''));

       $variables['DEMANDADO'] = $this->formatearValoresParte($juicio->demandados->pluck('businame'));
       $variables['DEMANDADO_IDENTIFICACION'] = $this->formatearValoresParte($juicio->demandados->pluck('valueidenti'));
       $variables['DEMANDADO_DIRECCION'] = $this->formatearValoresParte($juicio->demandados->pluck('address'));
       $variables['DEMANDADO_CORREO'] = $this->formatearValoresParte($juicio->demandados->pluck('email'));
       $variables['DEMANDADO_TELEFONO'] = $this->formatearValoresParte($juicio->demandados->pluck('phone'));
       $variables['DEMANDADO_ESTADO_CIVIL'] = $this->formatearValoresParte($juicio->demandados->pluck('estado_civil'));
       $variables['DEMANDADO_PROFESION_OCUPACION'] = $this->formatearValoresParte($juicio->demandados->pluck('profesion_ocupacion'));
       $variables['DEMANDADO_CANTON'] = $this->formatearValoresParte($juicio->demandados->map(fn($p) => $p->canton->nombre ?? ''));

       foreach($variables as $key => $value) {
           $textoHtml = str_ireplace('[' . $key . ']', $value, $textoHtml);
           $textoHtml = str_ireplace('{' . $key . '}', $value, $textoHtml);
       }

       return $textoHtml;
   }

   private function formatearValoresParte($valores): string
   {
       $valores = collect($valores)->values();

       if ($valores->count() <= 1) {
           return trim((string) $valores->first()) ?: '';
       }

       return $valores->map(function ($valor, $indice) {
           $valor = trim((string) $valor);
           return $valor === '' ? null : ($indice + 1) . ') ' . $valor;
       })->filter()->implode('; ');
   }
   public function cargarPlantilla(){
       if($this->plantilla_seleccionada_id){
            $plantilla = \App\Models\PlantillaTipoActividad::find($this->plantilla_seleccionada_id);
            if($plantilla){
                $this->contenido = $this->reemplazarVariables($plantilla->contenido);
                $this->dispatchBrowserEvent('set-actividad-editor-content', ['content' => $this->contenido]);
                $this->noty('Plantilla cargada ('.strlen($this->contenido).' caracteres)', 'noty', false);
            }
       } else {
           $this->noty('Por favor seleccione una plantilla primero', 'noty', false);
       }
   }

  

   public function addActividad(){
    if (!$this->usuarioPuedeTramitar()) return;
    if (!$this->exigirBaseProcesal()) return;
    $this->validate([
        'tipo_actividad_id' => 'required',
        'fecha_actividad' => 'required',
        'origen' => 'required'
    ]);

    $archivoPath = null;
    if ($this->archivo) {
        $archivoPath = app(\App\Services\JuicioStorageService::class)
            ->store($this->archivo, $this->selected_id, 'actividades/adjuntos');
    }

    $juicio = $this->cargarJuicioMaestro();
    $instanciaId = optional($juicio->instanciaActual)->id;
    $firmante = $this->resolverFirmanteActividad($juicio);
    $firmanteData = $firmante ? [
        'firmante_user_id' => $firmante->id,
        'firmante_nombre' => $firmante->name,
        'firmante_ci' => $firmante->ci,
        'firmante_matricula' => $firmante->matricula_profesional,
        'firmante_cargo' => 'Abogado Patrocinador / Representante',
    ] : [
        'firmante_user_id' => null,
        'firmante_nombre' => null,
        'firmante_ci' => null,
        'firmante_matricula' => null,
        'firmante_cargo' => null,
    ];

    if ($this->editModeActividad) {
            $actividad = \App\Models\Actividad::where('id', $this->selected_actividad_id)->where('juicio_id', $this->selected_id)->first();
            if (!$actividad) { $this->noty('Actividad no encontrada en este juicio.', 'noty', false, 'error'); return; }
              $tipoActividad = \App\Models\TipoActividad::find($this->tipo_actividad_id);

               $nuevoEstadoFirma = ($tipoActividad && $tipoActividad->es_firmable) ? 'pendiente' : 'no_requerida';
            // Si ya estaba firmada, no revertir
            if ($actividad->estado_firma === 'firmada') {
                $nuevoEstadoFirma = 'firmada';
            }
    
            $actividad->update([
                'tipo_actividad_id' => $this->tipo_actividad_id,
                'origen' => $this->origen,
                'fecha_actividad' => $this->fecha_actividad,
                'descripcion' => $this->descripcion,
                'contenido' => $this->contenido,
                'archivo' => $archivoPath ? $archivoPath : $actividad->archivo,
                'estado_procesal_id' => $actividad->estado_procesal_id ?: $this->estado_procesal_id,
                'estado_firma' => $nuevoEstadoFirma,
            ] + $firmanteData);
            $this->noty('Actividad actualizada', 'noty', false);
            \App\Models\JuicioHistorialEstado::create([
                'juicio_id'          => $this->selected_id,
                'juicio_instancia_id' => $actividad->juicio_instancia_id ?: $instanciaId,
                'user_id'            => auth()->id(),
                'estado_procesal_id' => $actividad->estado_procesal_id ?: $this->estado_procesal_id,
                'tipo_movimiento'    => 'actividad_editada',
                'referencia_tipo'    => 'Actividad',
                'referencia_id'      => $actividad->id,
                'descripcion'        => 'Se editó la actividad: ' . $this->descripcion,
            ]);
        }
        else
        {
            // MODO CREACIÓN
    $tipoActividad = \App\Models\TipoActividad::find($this->tipo_actividad_id);
    
    // DETERMINAR ESTADO_FIRMA SEGÚN TIPO
    $estadoFirmaInicial = ($tipoActividad && $tipoActividad->es_firmable) ? 'pendiente' : 'no_requerida';

    $nuevaActividad = \App\Models\Actividad::create([
            'juicio_id' => $this->selected_id,
            'juicio_instancia_id' => $instanciaId,
            'tipo_actividad_id' => $this->tipo_actividad_id,
            'user_id' => auth()->id(),
            'origen' => $this->origen,
            'fecha_actividad' => $this->fecha_actividad,
            'descripcion' => $this->descripcion,
            'contenido' => $this->contenido,
            'archivo' => $archivoPath,
            'estado_procesal_id' => $this->estado_procesal_id,
            'estado_firma' => $estadoFirmaInicial,
        ] + $firmanteData);
        $this->noty('Actividad registrada', 'noty', false);
        \App\Models\JuicioHistorialEstado::create([
        'juicio_id'          => $this->selected_id,
        'juicio_instancia_id' => $instanciaId,
        'user_id'            => auth()->id(),
        'estado_procesal_id' => $nuevaActividad->estado_procesal_id ?: $this->estado_procesal_id,
        'tipo_movimiento'    => 'actividad_creada',
        'referencia_tipo'    => 'Actividad',
        'referencia_id'      => $nuevaActividad->id,
        'descripcion'        => 'Se creó la actividad: ' . $this->descripcion,
    ]);
        
    }

    // El estado procesal se modifica únicamente desde la carátula.
    // La actividad conserva el estado vigente al momento de su creación.

    if ($this->juicio) $this->juicio->load('actividades.tipoActividad', 'actividades.documentos', 'estadoProcesal');

    $this->resetActividadInputs();

   }

    public function editActividad($id) {
        $actividad = \App\Models\Actividad::where('id', $id)->where('juicio_id', $this->selected_id)->first();
        if (!$actividad) { $this->noty('Actividad no encontrada en este juicio.', 'noty', false, 'error'); return; }
        if (strtolower($actividad->estado_firma ?? 'no_requerida') === 'firmada') {
            $this->noty('Actividad firmada digitalmente: no se puede editar para preservar la validez del firmado.', 'noty', false, 'error');
            return;
        }
        $this->selected_actividad_id = $id;
        $this->tipo_actividad_id = $actividad->tipo_actividad_id;
        $this->origen = $actividad->origen;
        $this->fecha_actividad = \Carbon\Carbon::parse($actividad->fecha_actividad)->format('Y-m-d\TH:i');
        $this->descripcion = $actividad->descripcion;
        $this->contenido = $actividad->contenido;
        $this->firmante_user_id = $actividad->firmante_user_id ?: $this->firmante_user_id;
        $this->editModeActividad = true;
        
        $this->dispatchBrowserEvent('set-actividad-editor-content', ['content' => $this->contenido]);
   }

   public function cancelEditActividad() {
        $this->resetActividadInputs();
   }

   public function destroyActividad($id) {
    if (!$this->usuarioPuedeTramitar()) return;
    if (!$this->exigirBaseProcesal()) return;
        $act = \App\Models\Actividad::where('id', $id)->where('juicio_id', $this->selected_id)->first();
        if (!$act) { $this->noty('Actividad no encontrada en este juicio.', 'noty', false, 'error'); return; }
        if (strtolower($act->estado_firma ?? 'no_requerida') === 'firmada') {
            $this->noty('Actividad firmada digitalmente: no se puede eliminar. El PDF firmado queda como constancia.', 'noty', false, 'error');
            return;
        }
        $act->delete();
        if ($this->juicio) $this->juicio->load('actividades.tipoActividad', 'actividades.documentos');
        $this->noty('Actividad eliminada', 'noty', false);
        \App\Models\JuicioHistorialEstado::create([
            'juicio_id'          => $this->selected_id,
            'user_id'            => auth()->id(),
            'estado_procesal_id' => $this->estado_procesal_id,
            'tipo_movimiento'    => 'actividad_eliminada',
            'referencia_tipo'    => 'Actividad',
            'referencia_id'      => $id,
            'descripcion'        => 'Se eliminó una actividad del juicio.',
        ]);
        if ($this->selected_actividad_id == $id) {
            $this->resetActividadInputs();
        }
   }

    private function resolverFirmanteActividad($juicio): ?\App\Models\User
    {
        if (!$juicio) return null;

        $candidatos = $juicio->abogados->filter(function ($abogado) {
            $rol = strtolower(trim($abogado->pivot->rol_en_juicio ?? ''));

            return ($abogado->profile ?? '') === 'Abogado'
                && str_contains($rol, 'patrocinador')
                && !empty($abogado->matricula_profesional);
        });

        $idPreferido = $this->firmante_user_id ?: $juicio->abogado_representante_id;

        return $candidatos->firstWhere('id', $idPreferido)
            ?: $candidatos->firstWhere('id', $juicio->abogado_representante_id)
            ?: $candidatos->firstWhere('id', auth()->id())
            ?: ($candidatos->count() === 1 ? $candidatos->first() : null);
    }

    public function resetActividadInputs(){
    $this->reset(['tipo_actividad_id', 'descripcion', 'contenido', 'nuevo_estado_id', 'firmante_user_id', 'archivo', 'tiene_plantilla_disponible', 'plantillas_disponibles', 'plantilla_seleccionada_id', 'editModeActividad', 'selected_actividad_id']);
    $this->dispatchBrowserEvent('set-actividad-editor-content', ['content' => '']);
   }
   

   public function saveAudiencia(){
    if (!$this->usuarioPuedeTramitar()) return;
    if (!$this->exigirBaseProcesal()) return;
    $this->validate([
                    'aud_fecha_hora' => 'required|date',
                    'aud_tipo_audiencia' => 'required|string|max:255',
                    'aud_sala_enlace' => 'nullable|string|max:255',
                    'aud_estado' => 'required|in:Programada,Realizada,Suspendida,Fallida',
                    'aud_acta_resumen' => 'nullable|string',
                    'aud_archivo' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
                ], [
                    'aud_fecha_hora.required' => 'Indique la fecha y hora de la audiencia.',
                    'aud_fecha_hora.date' => 'La fecha y hora no es válida.',
                    'aud_tipo_audiencia.required' => 'Indique el tipo de audiencia.',
                    'aud_tipo_audiencia.max' => 'El tipo no debe superar 255 caracteres.',
                    'aud_sala_enlace.max' => 'La sala/enlace no debe superar 255 caracteres.',
                    'aud_estado.required' => 'Seleccione el estado.',
                    'aud_estado.in' => 'Estado no válido.',
                    'aud_archivo.file'  => 'El archivo no se cargó completamente. Espere a que termine la subida e intente de nuevo.',
                    'aud_archivo.mimes' => 'Solo se permiten archivos PDF, DOC o DOCX.',
                    'aud_archivo.max'   => 'El archivo no debe superar los 10 MB.',
                ]);
   
    $juicio = $this->cargarJuicioMaestro();
    $instanciaId = optional(optional($juicio)->instanciaActual)->id;

    if ($this->editModeAudiencia) {
        // MODO EDICIÓN
        $audEdit = \App\Models\Audiencia::where('id', $this->audiencia_id)->where('juicio_id', $this->selected_id)->first();
        if (!$audEdit) { $this->noty('Audiencia no encontrada en este juicio.', 'noty', false, 'error'); return; }
        $audEdit->update([
            'fecha_hora'      => $this->aud_fecha_hora,
            'tipo_audiencia'  => $this->aud_tipo_audiencia,
            'sala_enlace'     => $this->aud_sala_enlace,
            'estado'          => $this->aud_estado,
            'acta_resumen'    => $this->aud_acta_resumen,
        ]);
        $this->noty('Audiencia actualizada correctamente.', 'noty', false);
        \App\Models\JuicioHistorialEstado::create([
            'juicio_id'          => $this->selected_id,
            'juicio_instancia_id' => $audEdit->juicio_instancia_id ?: $instanciaId,
            'user_id'            => auth()->id(),
            'estado_procesal_id' => $this->estado_procesal_id,
            'tipo_movimiento'    => 'audiencia_actualizada',
            'referencia_tipo'    => 'Audiencia',
            'referencia_id'      => $this->audiencia_id,
            'descripcion'        => 'Se actualizó la audiencia. Estado actual: ' . $this->aud_estado,
        ]);
    } else {
        // MODO CREACIÓN
        // dd($this->selected_id, $this->aud_fecha_hora, $this->aud_tipo_audiencia, $this->aud_sala_enlace, $this->aud_estado, $this->aud_acta_resumen);
            $nuevaAudiencia = \App\Models\Audiencia::create([
            'juicio_id'       => $this->selected_id,
            'juicio_instancia_id' => $instanciaId,
            'fecha_hora'      => $this->aud_fecha_hora,
            'tipo_audiencia'  => $this->aud_tipo_audiencia,
            'sala_enlace'     => $this->aud_sala_enlace,
            'estado'          => $this->aud_estado,
            'acta_resumen'    => $this->aud_acta_resumen,
        ]);
        $this->noty('Audiencia registrada correctamente.', 'noty', false);
      \App\Models\JuicioHistorialEstado::create([
            'juicio_id'          => $this->selected_id,
            'juicio_instancia_id' => $instanciaId,
            'user_id'            => auth()->id(),
            'estado_procesal_id' => $this->estado_procesal_id,
            'tipo_movimiento'    => 'audiencia_programada',
            'referencia_tipo'    => 'Audiencia',
            'referencia_id'      => $nuevaAudiencia->id,
            'descripcion'        => 'Se programó una audiencia para: ' . $this->aud_fecha_hora,
        ]);
    }
            
      // Si el usuario subió un archivo de acta desde la pestaña audiencias
    if ($this->aud_archivo) {
        // 1. Determinar ID de la audiencia (creación o edición)
        $idAud = $this->editModeAudiencia ? $this->audiencia_id : $nuevaAudiencia->id;

        // 2. BUSCAR DOCUMENTO EXISTENTE para esta audiencia
        $documentoExistente = \App\Models\Documento::where('origen_tipo', 'Audiencia')
            ->where('origen_id', $idAud)
            ->first();

        // 3. SI EXISTE: Eliminar archivo físico Y registro BD
        if ($documentoExistente) {
            if (\Storage::disk('public')->exists($documentoExistente->ruta_archivo)) {
                \Storage::disk('public')->delete($documentoExistente->ruta_archivo);
            }
            $documentoExistente->delete();
        }

        // 4. SUBIR NUEVO ARCHIVO
        $ruta = app(\App\Services\JuicioStorageService::class)
            ->store($this->aud_archivo, $this->selected_id, 'audiencias');
        $extension = $this->aud_archivo->getClientOriginalExtension();
        $pesoKb = filesize($this->aud_archivo->getRealPath()) / 1024;

        // 5. CREAR NUEVO REGISTRO DOCUMENTO Y VINCULARLO A LA AUDIENCIA
        $tipoActa = \App\Models\TipoDocumento::where('codigo', 'acta')->value('id');
        $documentoActa = new \App\Models\Documento();
        $documentoActa->fill([
            'juicio_id' => $this->selected_id,
            'juicio_instancia_id' => $instanciaId,
            'tipo_documento_id' => $tipoActa,
            'estado_procesal_id' => $this->estado_procesal_id,
            'origen_tipo' => 'Audiencia',
            'origen_id' => $idAud,
            'nombre' => 'Acta de Audiencia - ' . $this->aud_tipo_audiencia,
            'descripcion' => 'Acta o resumen de la audiencia del ' . \Carbon\Carbon::parse($this->aud_fecha_hora)->format('d/m/Y H:i'),
            'fecha_documento' => now()->toDateString(),
            'ruta_archivo' => $ruta,
            'tipo_archivo' => strtolower($extension),
            'created_by' => auth()->id(),
        ]);
        $documentoActa->setAttribute('tamaño_archivo', round($pesoKb, 2));
        $documentoActa->save();

        $audienciaDocumento = \App\Models\Audiencia::find($idAud);
        if ($audienciaDocumento) {
            $documentoActa->vincularA($audienciaDocumento, 'principal');
        }
        \App\Models\JuicioHistorialEstado::create([
            'juicio_id'          => $this->selected_id,
            'juicio_instancia_id' => $instanciaId,
            'user_id'            => auth()->id(),
            'estado_procesal_id' => $this->estado_procesal_id,
            'tipo_movimiento'    => $this->editModeAudiencia ? 'acta_resumen_actualizada' : 'acta_resumen_subida',
            'referencia_tipo'    => 'Audiencia',
            'referencia_id'      => $idAud,
            'descripcion'        => ($this->editModeAudiencia ? 'Se actualizó' : 'Se subió') . ' el acta de la audiencia: ' . $this->aud_tipo_audiencia,
        ]);

        // Limpiamos el archivo temporal
        $this->aud_archivo = null;
    }
        // Refrescar solo audiencias y documentos del expediente
        if ($this->juicio) $this->juicio->load('audiencias.documentos', 'documentos.tipoDocumento', 'documentos.estadoProcesal.fase', 'documentos.vinculos.vinculable');
        $this->resetAudienciaInputs();
   }

   public function editAudiencia($id){
    $aud =  \App\Models\Audiencia::where('id', $id)->where('juicio_id', $this->selected_id)->first();
    if (!$aud) { $this->noty('Audiencia no encontrada en este juicio.', 'noty', false, 'error'); return; }
    $this->audiencia_id = $id;
    $this->aud_fecha_hora = \Carbon\Carbon::parse($aud->fecha_hora)->format('Y-m-d\TH:i');
    $this->aud_tipo_audiencia = $aud->tipo_audiencia;
    $this->aud_sala_enlace = $aud->sala_enlace;
    $this->aud_estado = $aud->estado;
    $this->aud_acta_resumen = $aud->acta_resumen;
    $this->editModeAudiencia = true;
   }

    public function destroyAudiencia($id){
    if (!$this->usuarioPuedeTramitar()) return;
    if (!$this->exigirBaseProcesal()) return;
    $audDel = \App\Models\Audiencia::where('id', $id)->where('juicio_id', $this->selected_id)->first();
    if (!$audDel) { $this->noty('Audiencia no encontrada en este juicio.', 'noty', false, 'error'); return; }
    $audDel->delete();
    if ($this->juicio) $this->juicio->load('audiencias');
      if ($this->audiencia_id == $id) {
        $this->resetAudienciaInputs();
    }
    $this->noty('Audiencia eliminada correctamente.', 'noty', false);
    \App\Models\JuicioHistorialEstado::create([
        'juicio_id'          => $this->selected_id,
        'user_id'            => auth()->id(),
        'estado_procesal_id' => $this->estado_procesal_id,
        'tipo_movimiento'    => 'audiencia_eliminada',
        'referencia_tipo'    => 'Audiencia',
        'referencia_id'      => $id,
        'descripcion'        => 'Se eliminó una audiencia registrada en el juicio.',
    ]);
   }
   public function cancelEditAudiencia()
    {
        $this->resetAudienciaInputs();
    }

    public function resetAudienciaInputs()
    {
        $this->reset([
            'audiencia_id', 'aud_fecha_hora', 'aud_tipo_audiencia',
            'aud_sala_enlace', 'aud_acta_resumen', 'editModeAudiencia',
        ]);
        $this->aud_estado = 'Programada'; // valor por defecto
        $this->aud_archivo = null;
    }

// ─────────────────────────────────────────
// DOCUMENTOS (GESTOR GLOBAL)
// ─────────────────────────────────────────

    public function saveDocumentoGeneral()
    {
        if (!$this->usuarioPuedeTramitar()) return;
        if (!$this->exigirBaseProcesal()) return;

        $reglas = [
            'doc_nombre' => 'required|string|max:255',
            'doc_tipo_documento_id' => 'required|exists:tipos_documentos,id',
            'doc_estado_procesal_id' => [
                'nullable',
                Rule::exists('estados_procesales', 'id')->whereIn(
                    'fase_id',
                    \App\Models\Fase::where('materia_id', $this->materia_id)->pluck('id')
                ),
            ],
            'doc_descripcion' => 'nullable|string|max:2000',
            'doc_vinculo_tipo' => 'required|in:expediente,actividad,audiencia,consulta',
            'doc_archivo' => 'required|file|max:10240|mimes:pdf,doc,docx,jpg,jpeg,png,xls,xlsx',
        ];

        if ($this->doc_vinculo_tipo !== 'expediente') {
            $reglas['doc_vinculo_id'] = 'required|integer';
        }

        $this->validate($reglas, [
            'doc_nombre.required' => 'Indique un nombre para el documento.',
            'doc_tipo_documento_id.required' => 'Seleccione el tipo de documento.',
            'doc_tipo_documento_id.exists' => 'El tipo de documento no es válido.',
            'doc_estado_procesal_id.exists' => 'La etapa procesal no es válida.',
            'doc_vinculo_tipo.required' => 'Indique a qué se vincula el documento.',
            'doc_vinculo_tipo.in' => 'El vínculo seleccionado no es válido.',
            'doc_vinculo_id.required' => 'Seleccione el registro al que pertenece el documento.',
            'doc_archivo.required' => 'Seleccione el archivo a subir.',
            'doc_archivo.file' => 'El archivo no se cargó completamente. Espere y vuelva a intentar.',
            'doc_archivo.max' => 'El archivo no debe superar los 10 MB.',
            'doc_archivo.mimes' => 'Solo se permiten PDF, Word, imágenes o Excel.',
        ]);

        $destino = null;
        if ($this->doc_vinculo_tipo !== 'expediente') {
            $destino = $this->resolverDocumentoVinculo();
            if (!$destino) {
                $this->addError('doc_vinculo_id', 'El registro seleccionado no pertenece a este juicio.');
                return;
            }
        }

        $estadoDocumento = $this->doc_estado_procesal_id ?: $this->estado_procesal_id;
        $instanciaId = optional(optional($this->cargarJuicioMaestro())->instanciaActual)->id;

        if ($this->doc_vinculo_tipo === 'actividad'
            && $this->doc_usar_etapa_actividad
            && $destino instanceof \App\Models\Actividad) {
            $estadoDocumento = $destino->estado_procesal_id ?: $this->estado_procesal_id;
        }

        if ($destino && !empty($destino->juicio_instancia_id)) {
            $instanciaId = $destino->juicio_instancia_id;
        }

        $extension = strtolower($this->doc_archivo->getClientOriginalExtension());
        $pesoKb = filesize($this->doc_archivo->getRealPath()) / 1024;
        $hash = hash_file('sha256', $this->doc_archivo->getRealPath());
        $ruta = app(\App\Services\JuicioStorageService::class)
            ->store($this->doc_archivo, $this->selected_id, 'documentos');

        $nuevoDoc = new \App\Models\Documento();
        $nuevoDoc->fill([
            'juicio_id' => $this->selected_id,
            'juicio_instancia_id' => $instanciaId,
            'tipo_documento_id' => $this->doc_tipo_documento_id,
            'estado_procesal_id' => $estadoDocumento,
            'nombre' => $this->doc_nombre,
            'descripcion' => $this->doc_descripcion,
            'fecha_documento' => now()->toDateString(),
            'ruta_archivo' => $ruta,
            'tipo_archivo' => $extension,
            'hash' => $hash,
            'created_by' => auth()->id(),
        ]);
        $nuevoDoc->setAttribute('tamaño_archivo', round($pesoKb, 2));
        $nuevoDoc->save();

        if ($destino) {
            $nuevoDoc->vincularA($destino, 'principal');
        }

        $tipoNombre = \App\Models\TipoDocumento::find($this->doc_tipo_documento_id)->nombre ?? 'Documento';
        $vinculoNombre = $destino ? ' vinculado a ' . $this->doc_contexto_titulo : ' del expediente';

        \App\Models\JuicioHistorialEstado::create([
            'juicio_id' => $this->selected_id,
            'juicio_instancia_id' => $instanciaId,
            'user_id' => auth()->id(),
            'estado_procesal_id' => $this->estado_procesal_id,
            'tipo_movimiento' => 'documento_subido',
            'referencia_tipo' => 'Documento',
            'referencia_id' => $nuevoDoc->id,
            'descripcion' => 'Se subió un documento (' . $tipoNombre . ')' . $vinculoNombre . ': ' . $nuevoDoc->nombre,
        ]);

        $this->noty('Documento subido y vinculado correctamente.', 'noty', false);
        $this->doc_nombre = null;
        $this->doc_descripcion = null;
        $this->doc_archivo = null;
        $this->doc_tipo_documento_id = null;
        $this->resetValidation();

        if ($this->juicio) {
            $this->juicio->load('documentos.tipoDocumento', 'documentos.estadoProcesal.fase', 'documentos.vinculos.vinculable', 'actividades.documentos', 'audiencias.documentos');
        }
    }

    public function updatedDocArchivo()
    {
        if (!$this->doc_nombre && $this->doc_archivo) {
            $this->doc_nombre = pathinfo($this->doc_archivo->getClientOriginalName(), PATHINFO_FILENAME);
        }
    }

    public function updatedDocVinculoTipo($value)
    {
        $this->doc_vinculo_id = null;
        $this->doc_estado_procesal_id = $this->estado_procesal_id;
        $this->doc_usar_etapa_actividad = ($value === 'actividad');
        $this->doc_contexto_titulo = $value === 'expediente' ? 'Expediente del juicio' : '';
        $this->resetValidation('doc_vinculo_id');
    }

    public function updatedDocVinculoId($value)
    {
        $destino = $this->resolverDocumentoVinculo();
        $this->doc_contexto_titulo = $destino ? $this->etiquetaDocumentoVinculo($destino) : '';

        if ($this->doc_vinculo_tipo === 'actividad' && $destino instanceof \App\Models\Actividad) {
            $this->doc_usar_etapa_actividad = true;
            $this->doc_estado_procesal_id = $destino->estado_procesal_id ?: $this->estado_procesal_id;
        }
    }

    public function updatedDocUsarEtapaActividad($value)
    {
        if ($value && $this->doc_vinculo_tipo === 'actividad') {
            $destino = $this->resolverDocumentoVinculo();
            if ($destino instanceof \App\Models\Actividad) {
                $this->doc_estado_procesal_id = $destino->estado_procesal_id ?: $this->estado_procesal_id;
            }
        }
    }

    private function etiquetaDocumentoVinculo($destino): string
    {
        if ($destino instanceof \App\Models\Actividad) {
            return 'Actividad #' . $destino->id . ' · ' . ($destino->descripcion ?: 'Actividad');
        }
        if ($destino instanceof \App\Models\Audiencia) {
            return 'Audiencia #' . $destino->id . ' · ' . $destino->tipo_audiencia;
        }
        if ($destino instanceof \App\Models\Consulta) {
            return 'Consulta #' . $destino->id;
        }

        return 'Expediente del juicio';
    }

    private function resolverDocumentoVinculo()
    {
        $clases = [
            'actividad' => \App\Models\Actividad::class,
            'audiencia' => \App\Models\Audiencia::class,
            'consulta' => \App\Models\Consulta::class,
        ];

        $clase = $clases[$this->doc_vinculo_tipo] ?? null;
        if (!$clase || !$this->doc_vinculo_id) {
            return null;
        }

        return $clase::where('id', $this->doc_vinculo_id)
            ->where('juicio_id', $this->selected_id)
            ->first();
    }

    private function abrirDocumentosContexto(string $tipo, $id, string $titulo)
    {
        if (!$this->usuarioPuedeTramitar()) return;

        $this->doc_vinculo_tipo = $tipo;
        $this->doc_vinculo_id = $id;
        $this->doc_contexto_titulo = $titulo;
        $this->doc_usar_etapa_actividad = ($tipo === 'actividad');

        if ($tipo === 'actividad') {
            $actividad = \App\Models\Actividad::find($id);
            $this->doc_estado_procesal_id = $actividad?->estado_procesal_id ?: $this->estado_procesal_id;
        } else {
            $this->doc_estado_procesal_id = $this->estado_procesal_id;
        }

        $this->doc_modal = true;
        $this->resetValidation();
    }

    public function abrirDocumentosActividad($id)
    {
        $actividad = \App\Models\Actividad::with('tipoActividad')
            ->where('id', $id)
            ->where('juicio_id', $this->selected_id)
            ->first();

        if (!$actividad) {
            $this->noty('Actividad no encontrada en este juicio.', 'noty', false, 'error');
            return;
        }

        $titulo = 'Actividad #' . $actividad->id . ' · ' . ($actividad->descripcion ?: ($actividad->tipoActividad->nombre ?? 'Actividad'));
        $this->abrirDocumentosContexto('actividad', $actividad->id, $titulo);
    }

    public function abrirDocumentosAudiencia($id)
    {
        $audiencia = \App\Models\Audiencia::where('id', $id)
            ->where('juicio_id', $this->selected_id)
            ->first();

        if (!$audiencia) {
            $this->noty('Audiencia no encontrada en este juicio.', 'noty', false, 'error');
            return;
        }

        $this->abrirDocumentosContexto('audiencia', $audiencia->id, 'Audiencia #' . $audiencia->id . ' · ' . $audiencia->tipo_audiencia);
    }

    public function cerrarDocumentosModal()
    {
        $this->doc_modal = false;
        $this->resetValidation();
    }
    public function destroyDocumento($id){
        if (!$this->usuarioPuedeTramitar()) return;
        if (!$this->exigirBaseProcesal()) return;
        $doc = \App\Models\Documento::where('id', $id)->where('juicio_id', $this->selected_id)->first();
        if (!$doc) { $this->noty('Documento no encontrado en este juicio.', 'noty', false, 'error'); return; }
        $docId = $doc->id;
        $docNombre = $doc->nombre;
        // Eliminar el archivo físicamente solo si no lo usa otro registro
        $archivoCompartido = \App\Models\TareaAdjunto::where('ruta_archivo', $doc->ruta_archivo)->exists()
            || \App\Models\Documento::where('ruta_archivo', $doc->ruta_archivo)
                ->where('id', '!=', $doc->id)
                ->exists();

        if (!$archivoCompartido && \Storage::disk('public')->exists($doc->ruta_archivo)) {
            \Storage::disk('public')->delete($doc->ruta_archivo);
        }
        // Eliminar el registro de la base de datos
        $doc->delete();
          // Registrar en el historial
        \App\Models\JuicioHistorialEstado::create([
            'juicio_id'       => $this->selected_id,
            'user_id'         => auth()->id(),
            'estado_procesal_id' => $this->estado_procesal_id, 
            'tipo_movimiento' => 'documento_eliminado',
            'referencia_tipo' => 'Documento',
            'referencia_id'   => $docId,
            'descripcion'     => 'Se eliminó el documento: ' . $docNombre,
        ]);
        $this->noty('Documento eliminado.', 'noty', false);
        if ($this->juicio) $this->juicio->load('documentos.tipoDocumento', 'documentos.estadoProcesal.fase', 'documentos.vinculos.vinculable');
    }


    private function dependenciaActualId(): ?int
    {
        $juicio = $this->juicio ?: $this->cargarJuicioMaestro();
        $id = optional(optional($juicio)->instanciaActual)->dependencia_id ?: $this->unidad_id;
        return $id ? (int) $id : null;
    }

    private function asignarFuncionarioAlJuicio(\App\Models\Funcionario $funcionario, string $rol): bool
    {
        $juicio = $this->cargarJuicioMaestro();
        if (!$juicio) {
            $this->noty('No tiene permiso para ver este juicio.', 'noty', false, 'error');
            return false;
        }

        $instancia = $juicio->instanciaActual;
        if (!$instancia) {
            $this->noty('Guarde la causa para crear su instancia inicial antes de asignar funcionarios.', 'noty', false, 'error');
            return false;
        }

        if ($instancia->funcionarios()->where('funcionario_id', $funcionario->id)->exists()) {
            $this->noty('Este funcionario ya está asignado en la instancia actual.', 'noty', false);
            return false;
        }

        $instancia->funcionarios()->attach($funcionario->id, [
            'rol' => $rol,
            'es_ponente' => str_contains(mb_strtolower($rol), 'ponente'),
        ]);

        \App\Models\JuicioHistorialEstado::create([
            'juicio_id' => $this->selected_id,
            'juicio_instancia_id' => $instancia->id,
            'user_id' => auth()->id(),
            'estado_procesal_id' => $this->estado_procesal_id,
            'tipo_movimiento' => 'funcionario_asignado',
            'referencia_tipo' => 'Funcionario',
            'referencia_id' => $funcionario->id,
            'descripcion' => 'Se asignó un funcionario con el rol de: ' . $rol,
        ]);

        if ($this->juicio) {
            $this->juicio->load('instanciaActual.funcionarios', 'instancias.funcionarios');
        }

        return true;
    }

    public function showQuickFuncionario()
    {
        if (!$this->selected_id || $this->selected_id <= 0) {
            $this->noty('Debe guardar el juicio primero.', 'noty', false);
            return;
        }
        if (!$this->usuarioPuedeTramitar()) return;
        $dependenciaId = $this->dependenciaActualId();
        if (!$dependenciaId) {
            $this->noty('Seleccione y guarde la dependencia antes de crear un funcionario.', 'noty', false, 'error');
            return;
        }

        $this->resetValidation();
        $this->reset(['qf_nombre', 'qf_cargo', 'qf_telefono', 'qf_email', 'qf_rol_en_juicio']);
        $this->qf_unidad_nombre = \App\Models\Unidad::whereKey($dependenciaId)->value('nombre') ?? '';
        $this->showQuickFuncionario = true;
    }

    public function closeQuickFuncionario()
    {
        $this->showQuickFuncionario = false;
        $this->resetValidation();
    }

    public function updatedQfCargo($value)
    {
        $mapa = [
            'Juez' => 'Juez Ponente',
            'Fiscal' => 'Fiscal',
            'Secretario' => 'Secretario',
            'Ayudante' => 'Ayudante Judicial',
            'Citador' => 'Citador',
        ];

        if (isset($mapa[$value])) {
            $this->qf_rol_en_juicio = $mapa[$value];
        }
    }

    public function saveQuickFuncionario()
    {
        if (!$this->selected_id || $this->selected_id <= 0) {
            $this->noty('Debe guardar el juicio primero.', 'noty', false);
            return;
        }
        if (!$this->usuarioPuedeTramitar()) return;
        if (!$this->exigirBaseProcesal()) return;
        $dependenciaId = $this->dependenciaActualId();
        if (!$dependenciaId) {
            $this->noty('Seleccione y guarde la dependencia antes de crear un funcionario.', 'noty', false, 'error');
            return;
        }

        $this->validate([
            'qf_nombre' => 'required|min:3|max:50|unique:funcionarios,nombre',
            'qf_cargo' => 'required|in:Juez,Fiscal,Secretario,Ayudante,Citador,Otro',
            'qf_telefono' => 'nullable|string|max:20',
            'qf_email' => 'nullable|email|max:255|unique:funcionarios,email',
            'qf_rol_en_juicio' => 'required|string|max:100',
        ], [
            'qf_nombre.required' => 'Ingrese el nombre del funcionario.',
            'qf_nombre.min' => 'El nombre debe tener al menos 3 caracteres.',
            'qf_nombre.unique' => 'El funcionario ya existe en el sistema.',
            'qf_cargo.required' => 'Seleccione el cargo.',
            'qf_email.email' => 'Ingrese un correo válido.',
            'qf_email.unique' => 'El correo ya está registrado.',
            'qf_rol_en_juicio.required' => 'Seleccione el rol en el juicio.',
        ]);

        try {
            $funcionario = \App\Models\Funcionario::create([
                'nombre' => $this->qf_nombre,
                'cargo' => $this->qf_cargo,
                'telefono' => $this->qf_telefono ?: null,
                'email' => $this->qf_email ?: null,
            ]);
            $funcionario->unidades()->sync([$dependenciaId]);

            if (!$this->asignarFuncionarioAlJuicio($funcionario, $this->qf_rol_en_juicio)) {
                return;
            }

            $this->showQuickFuncionario = false;
            $this->reset(['qf_nombre', 'qf_cargo', 'qf_telefono', 'qf_email', 'qf_rol_en_juicio']);
            $this->noty('Funcionario creado y asignado al juicio.', 'noty', false);
        } catch (\Throwable $e) {
            \Log::error('[QUICK_FUNCIONARIO] ' . $e->getMessage());
            $this->noty('No se pudo crear el funcionario: ' . $e->getMessage(), 'noty', false, 'error');
        }
    }

    public function updatedSearchFuncionario($value){

    $this->funcionario_id = null; //reseteamos el id del funcionario seleccionado
    $this->showFuncionarioDropdown  = true; 
    // 1. Validar por seguridad en el backend que exista una unidad seleccionada
    $dependenciaId = $this->dependenciaActualId();
    if (!$dependenciaId) {
        $this->funcionarios_list = [];
        return;
    }
        if(strlen($value)>0){
            $this->funcionarios_list = \App\Models\Funcionario::where(function($q) use ($value) {
                    $q->where('nombre', 'like', "%$value%")
                      ->orWhere('cargo', 'like', "%$value%");
                })
             // 2. Filtramos solo los funcionarios de la dependencia actual
              ->whereHas('unidades', function($query) use ($dependenciaId) {
                $query->where('unidad_id', $dependenciaId);
            })
            ->orderBy('nombre','asc')
            ->limit(5)
            ->get();
        } else {
            $this->funcionarios_list = [];

        }
    }

    //se ejecuta cuando al hacer clic en un funcionario de la lista desplegable
    // Pre-llena el rol con el cargo base cuando coincide con una opción
    public function selectFuncionario($id, $name, $cargo = null){
        $this->funcionario_id = $id;
        $this->searchFuncionario = $name;
        $mapa = ['Juez' => 'Juez Ponente', 'Fiscal' => 'Fiscal', 'Secretario' => 'Secretario', 'Ayudante' => 'Ayudante Judicial', 'Citador' => 'Citador'];
        if ($cargo && isset($mapa[trim($cargo)])) {
            $this->rol_en_juicio = $mapa[trim($cargo)];
        }
         $this->funcionarios_list = [];
        $this->showFuncionarioDropdown  = false;
    }

    //metodo para asignar un funcionario a un juicio
    public function addFuncionario(){
        if (!$this->usuarioPuedeTramitar()) return;
        if (!$this->exigirBaseProcesal()) return;
        if(!$this->selected_id || $this->selected_id <=0){
            $this->noty('Debe guardar el juicio primero.', 'noty', false);
             $this->tab = 'juicio'; // volver a la pestaña de juicio para guardar primero
            return;           
        }
        if (!$this->funcionario_id || $this->funcionario_id <= 0)
        {
            $this->noty('Seleccione un funcionario válido.', 'noty', false);
            return;           
        }
         if (empty($this->rol_en_juicio)) {
        $this->noty('Seleccione o escriba el rol del funcionario en el juicio.', 'noty', false);
        return;
        }

        $funcionario = \App\Models\Funcionario::find($this->funcionario_id);
        if (!$funcionario) {
            $this->noty('El funcionario seleccionado no existe.', 'noty', false, 'error');
            return;
        }

        if (!$this->asignarFuncionarioAlJuicio($funcionario, $this->rol_en_juicio)) return;

        $this->noty('Funcionario asignado con éxito.', 'noty', false);
        $this->reset(['funcionario_id', 'searchFuncionario', 'rol_en_juicio', 'funcionarios_list']);
    }

    public function removeFuncionario($funcionarioId){
        if (!$this->usuarioPuedeTramitar()) return;
        if (!$this->exigirBaseProcesal()) return;
        if (!$this->selected_id || $this->selected_id <= 0) return;
        $juicio = $this->cargarJuicioMaestro();
        if (!$juicio) { $this->noty('No tiene permiso para ver este juicio.', 'noty', false); return; }
        $instancia = $juicio->instanciaActual;
        if (!$instancia) { $this->noty('No hay instancia activa.', 'noty', false, 'error'); return; }
        $instancia->funcionarios()->detach($funcionarioId);
        if ($this->juicio) $this->juicio->load('instanciaActual.funcionarios', 'instancias.funcionarios');
        \App\Models\JuicioHistorialEstado::create([
        'juicio_id'          => $this->selected_id,
        'juicio_instancia_id' => $instancia->id,
        'user_id'            => auth()->id(),
        'estado_procesal_id' => $this->estado_procesal_id,
        'tipo_movimiento'    => 'funcionario_removido',
        'referencia_tipo'    => 'Funcionario',
        'referencia_id'      => $funcionarioId,
        'descripcion'        => 'Se removió un funcionario asignado a la instancia actual.',
    ]);
        $this->noty('Funcionario removido del juicio.', 'noty', false);
    }

    //descargar acta de word
    public function descargarWord(Audiencia $audiencia){
        //dd($audiencia->acta_resumen);
        if (!$this->esAdmin() && !\App\Models\Juicio::where('id', $audiencia->juicio_id)->whereHas('abogados', fn($q) => $q->where('user_id', auth()->id()))->exists()) {
            $this->noty('No tiene permiso para descargar este documento.', 'noty', false, 'error');
            return;
        }
        $contenido = $audiencia->acta_resumen;
        $documentoWord = "<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>
                    <head><meta charset='utf-8'><title>Acta Resumen</title></head>
                    <body style='font-family: Arial, sans-serif;'>
                        {$contenido}
                    </body>
                    </html>";
        //dd($documentoWord);
        $nombreArchivo =  "Acta audiencia_" . $audiencia->id . "_" . now()->format('dmY') . ".docx";

        // 3. Retornar la descarga forzando las cabeceras HTTP de Word
    return response()->streamDownload(function () use ($documentoWord) {
        echo $documentoWord;
    }, $nombreArchivo, [
        'Content-Type' => 'application/msword',
        'Cache-Control' => 'max-age=0, no-cache, must-revalidate, proxy-revalidate'
    ]);      

    }

    // Descargar acta resumen en PDF (misma fuente que el Word: campo acta_resumen)
public function descargarPdf(Audiencia $audiencia)
{
    if (!$this->esAdmin() && !\App\Models\Juicio::where('id', $audiencia->juicio_id)->whereHas('abogados', fn($q) => $q->where('user_id', auth()->id()))->exists()) {
        $this->noty('No tiene permiso para descargar este documento.', 'noty', false, 'error');
        return;
    }
    $audiencia->refresh(); // trae el texto recién editado, no el de caché

    if (empty(trim(strip_tags($audiencia->acta_resumen ?? '')))) {
        $this->noty('Esta audiencia no tiene acta resumen para generar.', 'noty', false, 'error');
        return;
    }

    $contenido = $audiencia->acta_resumen; // <-- MISMA variable que usa descargarWord

    $html = "<html>
                <head><meta charset='utf-8'>
                <style>body { font-family: DejaVu Sans, sans-serif; }</style>
                </head>
                <body style='font-family: DejaVu Sans, sans-serif;'>
                    {$contenido}
                </body>
            </html>";

    $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');
    $nombreArchivo = "Acta audiencia_" . $audiencia->id . "_" . now()->format('dmY') . ".pdf";

    return response()->streamDownload(function () use ($pdf) {
        echo $pdf->output();
    }, $nombreArchivo, [
        'Content-Type' => 'application/pdf',
    ]);
}


    private function asignarAbogadoAlJuicio(\App\Models\User $abogado, string $rol = 'Abogado Patrocinador'): bool
    {
        $juicio = $this->cargarJuicioMaestro();
        if (!$juicio) {
            $this->noty('No tiene permiso para ver este juicio.', 'noty', false, 'error');
            return false;
        }

        if ($juicio->abogados()->where('user_id', $abogado->id)->exists()) {
            $this->noty('Este abogado ya está asignado al juicio.', 'noty', false);
            return false;
        }

        $juicio->abogados()->attach($abogado->id, ['rol_en_juicio' => $rol]);

        if (str_contains(strtolower($rol), 'patrocinador') && !$juicio->abogado_representante_id) {
            $juicio->abogado_representante_id = $abogado->id;
            $juicio->saveQuietly();
        }

        \App\Services\Notificador::enviar(
            \App\Services\Notificador::sinActor([$abogado->id]),
            \App\Services\Notificador::payload(
                'Caso asignado',
                'Se te asignó el caso ' . ($juicio->cod_satje ?: '#' . $juicio->id) . '.',
                '/juicios',
                'juicio',
                'fas fa-gavel',
                'info',
                'juicio',
                $juicio->id
            ),
            "juicio:{$juicio->id}:asignado:{$abogado->id}"
        );

        \App\Services\Notificador::enviar(
            \App\Services\Notificador::sinActor(\App\Services\Notificador::admins()),
            \App\Services\Notificador::payload(
                'Caso asignado a abogado',
                'Se asignó el caso ' . ($juicio->cod_satje ?: '#' . $juicio->id) . " a {$abogado->name}.",
                '/juicios',
                'juicio',
                'fas fa-gavel',
                'info',
                'juicio',
                $juicio->id
            ),
            "juicio:{$juicio->id}:asignado_admin:{$abogado->id}"
        );

        \App\Models\JuicioHistorialEstado::create([
            'juicio_id' => $this->selected_id,
            'user_id' => auth()->id(),
            'estado_procesal_id' => $this->estado_procesal_id,
            'tipo_movimiento' => 'abogado_asignado',
            'referencia_tipo' => 'User',
            'referencia_id' => $abogado->id,
            'descripcion' => 'Se asignó un abogado patrocinador al juicio.',
        ]);

        if ($this->juicio) {
            $this->juicio->load('abogados');
        }

        return true;
    }

    public function showQuickAbogado()
    {
        if (!$this->selected_id || $this->selected_id <= 0) {
            $this->noty('Debe guardar el juicio primero.', 'noty', false);
            return;
        }
        if (!$this->usuarioPuedeGestionarPatrocinador()) return;

        $this->resetValidation();
        $this->reset(['qa_name', 'qa_ci', 'qa_matricula', 'qa_phone', 'qa_email', 'qa_password', 'qa_password_confirmation']);
        $this->showQuickAbogado = true;
    }

    public function closeQuickAbogado()
    {
        $this->showQuickAbogado = false;
        $this->resetValidation();
    }

    public function saveQuickAbogado()
    {
        if (!$this->selected_id || $this->selected_id <= 0) {
            $this->noty('Debe guardar el juicio primero.', 'noty', false);
            return;
        }
        if (!$this->usuarioPuedeGestionarPatrocinador()) return;

        $this->validate([
            'qa_name' => 'required|min:3|max:50|unique:users,name',
            'qa_ci' => 'required|min:10|max:13|unique:users,ci',
            'qa_matricula' => 'required|string|max:30|unique:users,matricula_profesional',
            'qa_phone' => 'required|string|max:20',
            'qa_email' => 'required|email|max:255|unique:users,email',
            'qa_password' => 'required|string|min:8|confirmed',
        ], [
            'qa_name.required' => 'Ingrese el nombre del abogado.',
            'qa_name.min' => 'El nombre debe tener al menos 3 caracteres.',
            'qa_name.unique' => 'Ya existe un usuario con ese nombre.',
            'qa_ci.required' => 'Ingrese la cédula o RUC.',
            'qa_ci.unique' => 'La cédula o RUC ya está registrada.',
            'qa_matricula.required' => 'Ingrese la matrícula profesional.',
            'qa_matricula.unique' => 'La matrícula profesional ya está registrada.',
            'qa_phone.required' => 'Ingrese el teléfono.',
            'qa_email.required' => 'Ingrese el correo.',
            'qa_email.email' => 'Ingrese un correo válido.',
            'qa_email.unique' => 'El correo ya está registrado.',
            'qa_password.required' => 'Ingrese una contraseña temporal.',
            'qa_password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'qa_password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        try {
            $abogado = \App\Models\User::create([
                'name' => $this->qa_name,
                'ci' => $this->qa_ci,
                'matricula_profesional' => $this->qa_matricula,
                'phone' => $this->qa_phone,
                'email' => $this->qa_email,
                'profile' => 'Abogado',
                'status' => 'ACTIVE',
                'password' => \Illuminate\Support\Facades\Hash::make($this->qa_password),
            ]);
            $abogado->syncRoles('Abogado');

            if (!$this->asignarAbogadoAlJuicio($abogado)) {
                return;
            }

            $this->showQuickAbogado = false;
            $this->reset(['qa_name', 'qa_ci', 'qa_matricula', 'qa_phone', 'qa_email', 'qa_password', 'qa_password_confirmation']);
            $this->noty('Abogado creado y asignado al juicio.', 'noty', false);
        } catch (\Throwable $e) {
            \Log::error('[QUICK_ABOGADO] ' . $e->getMessage());
            $this->noty('No se pudo crear el abogado: ' . $e->getMessage(), 'noty', false, 'error');
        }
    }

    // metodos de abogados patrocinadores de los juicios
  public function updatedSearchAbogado($value){
    $this->abogado_id = null;
    $this->showAbogadoDropdown = true; 
    
    if(strlen($value) > 0){
        // Busca en la tabla users asegurando que solo sean abogados
        $this->abogados_list = \App\Models\User::where('profile', 'abogado')
            ->where(function($query) use ($value) {
                $query->where('name', 'like', "%{$value}%")
                      ->orWhere('email', 'like', "%{$value}%");
            })
            ->orderBy('name', 'asc')
            ->limit(5)
            ->get();
    } else {
        $this->abogados_list = [];
    }
}


    public function selectAbogado($id, $name){
        $this->abogado_id = $id;
        $this->searchAbogado = $name;
        $this->abogados_list = [];
        $this->showAbogadoDropdown = false; 
    }

    public function addAbogado(){
        if(!$this->selected_id || $this->selected_id <= 0){
            $this->noty('Debe guardar el juicio primero.', 'noty', false);
            $this->tab = 'juicio';
            return;
        }
        // Gestionar abogados: el admin o quien tramita en el juicio (dueño incluido)
        if (!$this->usuarioPuedeGestionarPatrocinador()) return;
        if (!$this->abogado_id || $this->abogado_id <= 0){
            $this->noty('Seleccione un abogado válido.', 'noty', false);
            return;           
        }

        $abogado = \App\Models\User::whereKey($this->abogado_id)->where('profile', 'Abogado')->first();
        if (!$abogado) {
            $this->noty('El usuario seleccionado no tiene perfil de Abogado.', 'noty', false, 'error');
            return;
        }

        $rol = in_array($this->abogado_rol_juicio, ['Abogado Patrocinador', 'Abogado Tramitador'], true)
            ? $this->abogado_rol_juicio
            : 'Abogado Patrocinador';

        if (!$this->asignarAbogadoAlJuicio($abogado, $rol)) return;

        $this->noty('Abogado asignado con éxito.', 'noty', false);
        $this->reset(['abogado_id', 'searchAbogado', 'abogados_list']);
    }

    public function removeAbogado($userId){
        if (!$this->selected_id || $this->selected_id <= 0) return;
        // Gestionar abogados: el admin o quien tramita en el juicio (dueño incluido)
        if (!$this->usuarioPuedeGestionarPatrocinador()) return;
        $juicio = $this->cargarJuicioMaestro();
        if (!$juicio) { $this->noty('No tiene permiso para ver este juicio.', 'noty', false); return; }
        // Conteo en memoria sobre la relación ya cargada (sin consultas extra)
        $esPatro = $juicio->abogados->contains(function($a) use ($userId) {
            return (int) $a->id === (int) $userId
                && ($a->profile ?? '') === 'Abogado'
                && str_contains(strtolower(trim($a->pivot->rol_en_juicio ?? '')), 'abogado')
                && str_contains(strtolower(trim($a->pivot->rol_en_juicio ?? '')), 'patrocinador');
        });
        $totalPatro = $juicio->abogados->filter(function($a) {
            $rol = strtolower(trim($a->pivot->rol_en_juicio ?? ''));
            return ($a->profile ?? '') === 'Abogado'
                && str_contains($rol, 'abogado') && str_contains($rol, 'patrocinador');
        })->count();
         if ($esPatro && $totalPatro <= 1) {
            $this->noty('No se puede quitar: es el único patrocinador. Asigne otro abogado primero.', 'noty', false);
            return;
        }
        $juicio->abogados()->detach($userId);

        if ((int) $juicio->abogado_representante_id === (int) $userId) {
            $juicio->abogado_representante_id = null;
            $juicio->saveQuietly();
        }
        
        \App\Models\JuicioHistorialEstado::create([
            'juicio_id'          => $this->selected_id,
            'user_id'            => auth()->id(),
            'estado_procesal_id' => $this->estado_procesal_id,
            'tipo_movimiento'    => 'abogado_removido',
            'referencia_tipo'    => 'User',
            'referencia_id'      => $userId,
            'descripcion'        => 'Se removió un abogado patrocinador del juicio.',
        ]);

        $this->noty('Abogado removido del juicio.', 'noty', false);
        if ($this->juicio) $this->juicio->load('abogados', 'abogadoRepresentante');
    }

    public function marcarRepresentante($userId)
    {
        if (!$this->selected_id || $this->selected_id <= 0) return;
        if (!$this->usuarioPuedeGestionarPatrocinador()) return;

        $juicio = $this->cargarJuicioMaestro();
        if (!$juicio) return;

        $abogado = $juicio->abogados->first(function ($a) use ($userId) {
            $rol = strtolower(trim($a->pivot->rol_en_juicio ?? ''));

            return (int) $a->id === (int) $userId
                && ($a->profile ?? '') === 'Abogado'
                && str_contains($rol, 'patrocinador');
        });

        if (!$abogado) {
            $this->noty('Solo un abogado patrocinador puede ser representante del juicio.', 'noty', false, 'error');
            return;
        }

        if (!$abogado->matricula_profesional) {
            $this->noty('Registre la matrícula profesional del abogado antes de designarlo representante.', 'noty', false, 'error');
            return;
        }

        $juicio->abogado_representante_id = $abogado->id;
        $juicio->saveQuietly();
        $this->juicio = $this->cargarJuicioMaestro($juicio->id, true);
        $this->noty('Representante del juicio actualizado.', 'noty', false);
    }


    private function cargarCatalogosInstancia(): void
    {
        $this->inst_tipos_instancia = \App\Models\TipoInstancia::where('activo', true)->orderBy('orden')->get();
        $this->inst_tipos_recurso = \App\Models\TipoRecurso::where('activo', true)->orderBy('nombre')->get();
    }

    private function cargarDependenciasInstancia($tipoInstanciaId): void
    {
        $tipo = $tipoInstanciaId ? \App\Models\TipoInstancia::find($tipoInstanciaId) : null;
        $permitidos = $tipo?->tiposDependenciaPermitidos() ?? [];

        $query = \App\Models\Unidad::where('activo', true);
        if (!empty($permitidos)) {
            $query->whereIn('tipo', $permitidos);
        }

        $this->inst_dependencias = $query->orderBy('tipo')->orderBy('nombre', 'asc')->get();
    }

    private function cargarEstadosInstancia($tipoInstanciaId): void
    {
        if (!$this->juicio) {
            $this->inst_estados = [];
            return;
        }

        $procedimiento = optional(optional($this->juicio->asunto)->procedimiento);
        $materiaId = $procedimiento->materia_id ?? null;
        $tipoAccionId = $procedimiento->tipo_accion_id ?? null;

        if (!$materiaId) {
            $this->inst_estados = [];
            return;
        }

        $this->inst_estados = EstadoProcesal::whereHas('fase', function ($q) use ($materiaId, $tipoAccionId, $tipoInstanciaId) {
            $q->where('materia_id', $materiaId);
            if ($tipoAccionId) {
                $q->where(function ($qr) use ($tipoAccionId) {
                    $qr->whereNull('tipo_accion_id')->orWhere('tipo_accion_id', $tipoAccionId);
                });
            }
            if ($tipoInstanciaId) {
                $q->where(function ($qr) use ($tipoInstanciaId) {
                    $qr->whereNull('tipo_instancia_id')->orWhere('tipo_instancia_id', $tipoInstanciaId);
                });
            }
        })->with('fase')->orderBy('fase_id')->orderBy('nombre')->get();
    }

    public function abrirInstanciaModal()
    {
        if (!$this->selected_id || !$this->juicio) {
            $this->noty('Debe guardar la causa primero.', 'noty', false, 'error');
            return;
        }
        if (!$this->puedeGestionarInstancias($this->juicio)) {
            $this->noty('No tiene permiso para gestionar instancias de esta causa.', 'noty', false, 'error');
            return;
        }

        $this->resetValidation();
        $this->reset([
            'inst_tipo_instancia_id', 'inst_tipo_recurso_id', 'inst_recurrente',
            'inst_dependencia_id', 'inst_estado_procesal_id', 'inst_fecha_ingreso',
            'inst_numero_proceso_judicial', 'inst_observaciones',
        ]);

        $this->cargarCatalogosInstancia();
        $actual = optional($this->juicio->instanciaActual)->tipoInstancia?->codigo;
        $defaultCode = match ($actual) {
            'PREPROCESAL_FISCAL' => 'PRIMERA_INSTANCIA',
            'PRIMERA_INSTANCIA' => 'SEGUNDA_INSTANCIA',
            'SEGUNDA_INSTANCIA' => 'CASACION',
            default => 'PRIMERA_INSTANCIA',
        };
        $default = $this->inst_tipos_instancia->firstWhere('codigo', $defaultCode)
            ?: $this->inst_tipos_instancia->first();
        $this->inst_tipo_instancia_id = $default?->id;
        $this->inst_fecha_ingreso = now()->toDateString();
        $this->cargarDependenciasInstancia($this->inst_tipo_instancia_id);
        $this->cargarEstadosInstancia($this->inst_tipo_instancia_id);
        $this->inst_estado_procesal_id = $this->inst_estados->first()?->id;
        $this->inst_tipo_recurso_id = $this->inst_tipos_recurso
            ->firstWhere('codigo', $defaultCode === 'SEGUNDA_INSTANCIA' ? 'APELACION' : ($defaultCode === 'CASACION' ? 'CASACION' : ''))
            ?->id;
        $this->tab = 'instancias';
        $this->showInstanciaModal = true;
    }

    public function updatedInstTipoInstanciaId($value)
    {
        $this->inst_dependencia_id = null;
        $this->inst_estado_procesal_id = null;
        $this->cargarDependenciasInstancia($value);
        $this->cargarEstadosInstancia($value);
    }

    public function cerrarInstanciaModal()
    {
        $this->showInstanciaModal = false;
        $this->resetValidation();
    }

    public function saveInstancia()
    {
        if (!$this->juicio || !$this->selected_id) {
            $this->noty('Seleccione una causa primero.', 'noty', false, 'error');
            return;
        }
        if (!$this->puedeGestionarInstancias($this->juicio)) {
            $this->noty('No tiene permiso para gestionar instancias de esta causa.', 'noty', false, 'error');
            return;
        }

        $this->validate([
            'inst_tipo_instancia_id' => 'required|exists:tipos_instancia,id',
            'inst_tipo_recurso_id' => 'nullable|exists:tipos_recurso,id',
            'inst_recurrente' => 'nullable|string|max:40',
            'inst_dependencia_id' => 'required|exists:dependencias,id',
            'inst_estado_procesal_id' => 'required|exists:estados_procesales,id',
            'inst_fecha_ingreso' => 'required|date',
            'inst_numero_proceso_judicial' => 'nullable|string|max:255',
            'inst_observaciones' => 'nullable|string|max:1000',
        ], [
            'inst_tipo_instancia_id.required' => 'Seleccione el tipo de instancia.',
            'inst_dependencia_id.required' => 'Seleccione la dependencia.',
            'inst_estado_procesal_id.required' => 'Seleccione el estado procesal inicial.',
            'inst_fecha_ingreso.required' => 'Indique la fecha de ingreso.',
        ]);

        $tipo = \App\Models\TipoInstancia::find($this->inst_tipo_instancia_id);
        $procedimiento = optional(optional($this->juicio->asunto)->procedimiento);
        $estadoValido = \App\Models\EstadoProcesal::whereKey($this->inst_estado_procesal_id)
            ->whereHas('fase', function ($q) use ($procedimiento, $tipo) {
                $q->where('materia_id', $procedimiento->materia_id ?? null);
                if (!empty($procedimiento->tipo_accion_id)) {
                    $accionId = $procedimiento->tipo_accion_id;
                    $q->where(function ($qr) use ($accionId) {
                        $qr->whereNull('tipo_accion_id')->orWhere('tipo_accion_id', $accionId);
                    });
                }
                if ($tipo) {
                    $q->where(function ($qr) use ($tipo) {
                        $qr->whereNull('tipo_instancia_id')->orWhere('tipo_instancia_id', $tipo->id);
                    });
                }
            })->exists();

        if (!$estadoValido) {
            $this->addError('inst_estado_procesal_id', 'El estado procesal no corresponde a la materia, acción o tipo de instancia seleccionado.');
            return;
        }

        if ($tipo && !$tipo->esPreprocesal() && empty($this->juicio->cod_satje) && empty($this->inst_numero_proceso_judicial)) {
            $this->addError('inst_numero_proceso_judicial', 'Al pasar a sede judicial debe registrar el número de proceso judicial/SATJE.');
            return;
        }

        try {
            $instancia = app(\App\Services\JuicioInstanciaService::class)->abrirNueva($this->juicio, [
                'tipo_instancia_id' => $this->inst_tipo_instancia_id,
                'tipo_recurso_id' => $this->inst_tipo_recurso_id ?: null,
                'recurrente' => $this->inst_recurrente ?: null,
                'dependencia_id' => $this->inst_dependencia_id,
                'estado_procesal_id' => $this->inst_estado_procesal_id,
                'fecha_ingreso' => $this->inst_fecha_ingreso,
                'numero_proceso_judicial' => $this->inst_numero_proceso_judicial,
                'observaciones' => $this->inst_observaciones,
            ], auth()->id());

            $this->showInstanciaModal = false;
            $this->cargarJuicioMaestro($this->selected_id, true);
            $this->sincronizarCamposDesdeJuicio($this->cargarJuicioMaestro($this->selected_id, true));
            $this->tab = 'instancias';
            $this->noty('Instancia registrada. La instancia anterior quedó conservada en el historial.', 'noty', false);
        } catch (\Throwable $e) {
            \Log::error('[INSTANCIA] ' . $e->getMessage());
            $this->noty($e->getMessage(), 'noty', false, 'error');
        }
    }

    public function openRoadmap($id) {
        // Cargamos el juicio con su estado actual
        //dd($id);
        // Visibilidad: no-admin solo su juicio asignado
        if (!$this->esAdmin() && !$this->esAsistente()) {
            $uid = auth()->id();
            $permitido = \App\Models\Juicio::where('id', $id)
                ->whereHas('abogados', function ($q) use ($uid) {
                    $q->where('user_id', $uid);
                })->exists();
            if (!$permitido) {
                $this->noty('No tiene permiso para ver este juicio.', 'noty', false);
                return;
            }
        }
        // Si es el juicio ya abierto, reutilizar la carga maestra (estadoProcesal incluido)
        if ($this->juicio && $this->juicio->id == $id) {
            $this->juicio->loadMissing(['estadoProcesal']);
            $this->juicioRoadmap = $this->juicio;
        } else {
            $this->juicioRoadmap = \App\Models\Juicio::with('estadoProcesal')->find($id);
        }

        // Obtenemos el historial cronológicamente (de más antiguo a más reciente)
        $this->historialRoadmap = \App\Models\JuicioHistorialEstado::with('user')
            ->where('juicio_id', $id)
            ->orderBy('created_at', 'desc')
            ->get();
            
        $this->showRoadmapModal = true;
    }

    public function closeRoadmap() {
        $this->showRoadmapModal = false;
        $this->historialRoadmap = [];
        $this->juicioRoadmap = null;
    }

    public function descargarHistorialPdf()
    {
        $juicio = $this->juicioRoadmap
            ?: ($this->selected_id ? Juicio::with('estadoProcesal')->find($this->selected_id) : null);

        if (!$juicio) {
            $this->noty('No se encontró el juicio para descargar el historial.', 'noty', false, 'error');
            return;
        }

        if (!$this->esAdmin() && !$this->esAsistente()) {
            $permitido = Juicio::where('id', $juicio->id)
                ->whereHas('abogados', fn ($q) => $q->where('user_id', auth()->id()))
                ->exists();

            if (!$permitido) {
                $this->noty('No tiene permiso para descargar este historial.', 'noty', false, 'error');
                return;
            }
        }

        $juicio->loadMissing([
            'asunto.procedimiento.materia',
            'unidadJudicial',
            'estadoProcesal',
            'actores',
            'demandados',
        ]);

        $historial = \App\Models\JuicioHistorialEstado::with(['user', 'estadoProcesal'])
            ->where('juicio_id', $juicio->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $pdf = Pdf::loadView('pdf.historial-juicio', [
            'juicio' => $juicio,
            'historial' => $historial,
            'generadoEn' => now(),
        ])->setPaper('a4', 'portrait');

        $nombre = 'historial_' . \Illuminate\Support\Str::slug($juicio->cod_satje ?: 'juicio_' . $juicio->id)
            . '_' . now()->format('Ymd_His') . '.pdf';

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, $nombre, ['Content-Type' => 'application/pdf']);
    }

   public function updatedFirmaArchivoPersonal(): void
{
    if ($this->firmaArchivoPersonal) {
        $this->validateOnly('firmaArchivoPersonal', [
            'firmaArchivoPersonal' => 'file|mimes:p12,pfx|max:2048',
        ], [
            'firmaArchivoPersonal.mimes' => 'El archivo debe ser .p12 o .pfx.',
            'firmaArchivoPersonal.max' => 'El archivo no debe superar 2 MB.',
        ]);
    }
}

   // Abrir modal para firmar actividad
public function abrirModalFirmar($actividadId)
{
    $actividad = \App\Models\Actividad::with(['tipoActividad', 'juicio.abogados'])->find($actividadId);

    if (!$actividad) {
        $this->noty('Actividad no encontrada', 'noty', false, 'error');
        return;
    }

    $service = app(\App\Services\ActividadSignatureService::class);
    $opciones = $service->opcionesFirma($actividad, auth()->user());

    if (!$opciones['puede_firmar']) {
        $this->noty($opciones['mensaje'] ?: 'No puede firmar esta actividad.', 'noty', false, 'error');
        return;
    }

    $this->actividadAFirmar = $actividad;
    $this->firmaOpciones = $opciones;
    $this->firmaModo = $opciones['modo'];
    $this->firmaOrigen = $opciones['predeterminado']
        ?: ($opciones['personal']['disponible'] ? 'personal' : 'despacho');
    $this->showFirmarModal = true;
    $this->firmaPasswordConfirm = '';
    $this->firmaArchivoPersonal = null;
    $this->dispatchBrowserEvent('modal-firmar-abrir', ['actividadId' => $actividadId]);
}

// Confirmar firma con contraseña del certificado
public function confirmarFirma()
{
    $this->validate([
        'firmaOrigen' => 'required|in:personal,despacho',
        'firmaPasswordConfirm' => 'required|string',
        'firmaArchivoPersonal' => 'nullable|file|mimes:p12,pfx|max:2048',
    ], [
        'firmaOrigen.required' => 'Seleccione el certificado con el que firmará.',
        'firmaPasswordConfirm.required' => 'Ingrese la contraseña del certificado seleccionado.',
        'firmaArchivoPersonal.mimes' => 'El archivo debe ser .p12 o .pfx.',
        'firmaArchivoPersonal.max' => 'El archivo no debe superar 2 MB.',
    ]);

    $personalPath = null;
    if ($this->firmaOrigen === 'personal') {
        $savedPath = auth()->user()->firma_path;
        $hasSaved = $savedPath && \Illuminate\Support\Facades\Storage::disk('local')->exists($savedPath);

        if (!$this->firmaArchivoPersonal && !$hasSaved) {
            $this->addError('firmaArchivoPersonal', 'Seleccione su archivo de certificado personal.');
            return;
        }

        if ($this->firmaArchivoPersonal) {
            $personalPath = $this->firmaArchivoPersonal->getRealPath();
        }
    }

    try {
        $service = app(\App\Services\ActividadSignatureService::class);
        $service->firmar($this->actividadAFirmar, auth()->user(), $this->firmaOrigen, $this->firmaPasswordConfirm, $personalPath);

        $this->showFirmarModal = false;
        $this->firmaPasswordConfirm = '';
        $this->firmaOpciones = [];
        $this->firmaArchivoPersonal = null;
        $this->actividadAFirmar = null;
        $this->noty('Actividad firmada correctamente', 'noty', false, 'success');

        // Refrescar solo actividades y abogados (lo único que pudo cambiar)
        if ($this->juicio) $this->juicio->load('actividades.tipoActividad', 'abogados');

    } catch (\Exception $e) {
        \Log::error('Error firmando actividad: ' . $e->getMessage());
        $this->addError('firmaPasswordConfirm', $e->getMessage());
    }
}

// Cerrar modal
public function cancelarFirma()
{
    $this->showFirmarModal = false;
    $this->firmaPasswordConfirm = '';
    $this->firmaOpciones = [];
    $this->firmaArchivoPersonal = null;
    $this->actividadAFirmar = null;
}

// Descargar PDF firmado
public function descargarFirmado($actividadId)
{
    $actividad = \App\Models\Actividad::find($actividadId);
    if (!$actividad || !$actividad->pdf_firmado_path) {
        $this->noty('No hay PDF firmado disponible', 'noty', false, 'error');
        return;
    }
    // Solo quien puede ver el juicio dueño del documento (mismo criterio que la carga maestra)
    $veJuicio = $this->esAdmin() || \App\Models\Juicio::where('id', $actividad->juicio_id)
        ->whereHas('abogados', fn($q) => $q->where('user_id', auth()->id()))->exists();
    if (!$veJuicio) {
        $this->noty('No tiene permiso para descargar este documento.', 'noty', false, 'error');
        return;
    }
    $rutaFirmado = $actividad->pdf_firmado_path;
    if (!\Storage::disk('public')->exists($rutaFirmado)) {
        $rutaFirmado = 'actividades/firmados/' . $rutaFirmado;
    }

    return response()->streamDownload(function () use ($rutaFirmado) {
        echo \Storage::disk('public')->get($rutaFirmado);
    }, $actividad->nombrePdf(), [
        'Content-Type' => 'application/pdf',
    ]);
}

    // Descargar actividad en PDF (al vuelo, sin almacenar): misma presentación que el firmado
    public function descargarActividadPdf($actividadId)
    {
        $actividad = \App\Models\Actividad::with('tipoActividad')->find($actividadId);
        if (!$actividad) { $this->noty('Actividad no encontrada.', 'noty', false, 'error'); return; }
        if (!$this->esAdmin() && !\App\Models\Juicio::where('id', $actividad->juicio_id)->whereHas('abogados', fn($q) => $q->where('user_id', auth()->id()))->exists()) {
            $this->noty('No tiene permiso para descargar este documento.', 'noty', false, 'error');
            return;
        }
        $pdfBytes = app(\App\Services\ActividadSignatureService::class)->pdfBytes($actividad);
        $this->registrarDescargaActividad($actividad, 'PDF');
        return response()->streamDownload(function () use ($pdfBytes) {
            echo $pdfBytes;
        }, $actividad->nombrePdf(), ['Content-Type' => 'application/pdf']);
    }

    // Descargar actividad en Word (HTML compatible, sin almacenar)
    public function descargarActividadWord($actividadId)
    {
        $actividad = \App\Models\Actividad::with(['tipoActividad', 'juicio'])->find($actividadId);
        if (!$actividad) { $this->noty('Actividad no encontrada.', 'noty', false, 'error'); return; }
        if (!$this->esAdmin() && !\App\Models\Juicio::where('id', $actividad->juicio_id)->whereHas('abogados', fn($q) => $q->where('user_id', auth()->id()))->exists()) {
            $this->noty('No tiene permiso para descargar este documento.', 'noty', false, 'error');
            return;
        }
        $titulo = 'Actividad: ' . ($actividad->tipoActividad->nombre ?? '') . ' - Juicio ' . ($actividad->juicio->cod_satje ?? '');
        $documentoWord = "<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>
                    <head><meta charset='utf-8'><title>{$titulo}</title></head>
                    <body style='font-family: Arial, sans-serif;'>
                        <h2>{$titulo}</h2>
                        <p>Fecha: " . \Carbon\Carbon::parse($actividad->fecha_actividad)->format('d/m/Y H:i') . "</p>
                        <p>" . ($actividad->descripcion ?? '') . "</p>
                        {$actividad->contenido}
                    </body>
                    </html>";
        $this->registrarDescargaActividad($actividad, 'Word');
        return response()->streamDownload(function () use ($documentoWord) {
            echo $documentoWord;
        }, "actividad_{$actividad->id}.doc", [
            'Content-Type' => 'application/msword',
            'Cache-Control' => 'max-age=0, no-cache, must-revalidate, proxy-revalidate'
        ]);
    }

    private function registrarDescargaActividad($actividad, $formato)
    {
        \App\Models\JuicioHistorialEstado::create([
            'juicio_id'          => $actividad->juicio_id,
            'user_id'            => auth()->id(),
            'estado_procesal_id' => $actividad->juicio->estado_procesal_id ?? $this->estado_procesal_id,
            'tipo_movimiento'    => 'documento_descargado',
            'referencia_tipo'    => 'Actividad',
            'referencia_id'      => $actividad->id,
            'descripcion'        => "Se descargó la actividad #{$actividad->id} en formato {$formato}.",
        ]);
    }

     public $listeners = [
        'resetUI',
        'Destroy',
        'restaurar' => 'restaurarJuicio'
    ];

    public function Destroy(Juicio $juicio)
    {
        if (auth()->user()->cannot('eliminar_juicio')) return;
        $id = $juicio->id;
        $tiene = \App\Models\Actividad::where('juicio_id', $id)->exists()
            || \App\Models\Audiencia::where('juicio_id', $id)->exists()
            || \App\Models\Documento::where('juicio_id', $id)->exists()
            || \App\Models\PagosJuicio::whereHas('finanza', fn($q) => $q->where('juicio_id', $id))->exists()
            || \App\Models\FinanzasJuicio::where('juicio_id', $id)->where(function($q) {
                    $q->where('honorarios_totales', '>', 0)->orWhere('gastos_extras', '>', 0);
                })->exists();
        $hist = function($tipo, $desc) use ($id) {
            \App\Models\JuicioHistorialEstado::create([
                'juicio_id' => $id, 'user_id' => auth()->id(),
                'estado_procesal_id' => $this->estado_procesal_id,
                'tipo_movimiento' => $tipo, 'referencia_tipo' => 'Juicio',
                'referencia_id' => $id, 'descripcion' => $desc,
            ]);
        };
        if (!$tiene) {
            // Vacío: solo Admin, borrado físico (desvincula pivots y config primero)
            if (!$this->esAdmin()) return;
            $juicio->abogados()->detach();
            $juicio->participantes()->detach();
            $juicio->funcionarios()->detach();
            \App\Models\FinanzasJuicio::where('juicio_id', $id)->delete();
            $hist('juicio_eliminado', 'Se eliminó definitivamente un juicio vacío.');
            $juicio->forceDelete();
            $this->noty('Juicio eliminado definitivamente.', 'noty', false);
            return;
        }
        // Con contenido: si hay dueño posible, solo él; si no hay nadie
        // asignado ni creador válido, solo el Admin (no se deja sin salida).
        $dueno = $this->duenoDelJuicio($id);
        if ($dueno !== null) {
            if ((int) auth()->id() !== (int) $dueno) {
                $this->noty('Solo el abogado dueño puede archivar este juicio.', 'noty', false, 'error');
                return;
            }
        } elseif (!$this->esAdmin()) {
            $this->noty('Este juicio no tiene abogado asignado: solo el Admin puede archivarlo.', 'noty', false, 'error');
            return;
        }
        $hist('juicio_archivado', 'Se archivó el juicio. Sus datos se conservan.');
        $juicio->delete();
        $this->noty('Juicio archivado. Sus datos se conservan.', 'noty', false);
    }

    public function restaurarJuicio($id)
    {
        if (!$this->esAdmin()) {
            $this->noty('Solo el Admin puede restaurar.', 'noty', false, 'error');
            return;
        }
        $j = \App\Models\Juicio::onlyTrashed()->find($id);
        if (!$j) {
            $this->noty('Juicio archivado no encontrado. Recargue la página.', 'noty', false, 'error');
            return;
        }
        $j->restore();
        \App\Models\JuicioHistorialEstado::create([
            'juicio_id' => $id, 'user_id' => auth()->id(),
            'estado_procesal_id' => $j->estado_procesal_id,
            'tipo_movimiento' => 'juicio_restaurado', 'referencia_tipo' => 'Juicio',
            'referencia_id' => $id, 'descripcion' => 'Se restauró un juicio archivado.',
        ]);
        $this->noty('Juicio restaurado.', 'noty', false);
    }

    
}


