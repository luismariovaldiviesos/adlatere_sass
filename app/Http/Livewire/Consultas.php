<?php

namespace App\Http\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\Consulta;
use App\Models\Customer;
use App\Models\Asunto;
use App\Models\Materia;
use App\Models\Procedimiento;
use App\Models\Juicio;
use App\Models\Actividad;
use App\Models\TipoActividad;
use App\Models\EstadoProcesal;
use App\Models\Factura;
use App\Models\DetalleFactura;
use App\Models\Product;
use App\Models\Category;
use App\Models\Documento;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Consultas extends Component
{
    use WithPagination, WithFileUploads;

    public $action = 'Listado', $componentName = 'Consultas', $search = '', $form = false, $selected_id = 0;
    public $soloLectura = false;
    private $pagination = 10;
    protected $paginationTheme = 'tailwind';

    // Formulario
    public $customer_id, $asunto_id, $abogado_id, $costo = 0, $notas;
    public $estado_pago = 'pendiente', $estado_atencion = 'pendiente';
    public $fecha_pago, $metodo_pago = 'Efectivo', $comprobante, $comprobante_actual, $facturar_ahora = false;

    // Registro de pago posterior a la atención
    public $pagoModalOpen = false, $pagoConsultaId = null, $pagoConsultaInfo = null;
    public $pagoMetodo = 'Efectivo', $pagoFecha, $pagoComprobante, $pagoComprobanteActual;

    // Cadena materia -> procedimiento -> asunto
    public $materias = [], $procedimientos = [], $asuntos = [];
    public $materia_id, $procedimiento_id;

    // Buscador de clientes (misma UX que Juicios)
    public $showDropdown = false;
    public $searchCustomer = '';
    public $customers = [];
    public $cliente_nombre = '';

    // Filtros del panel (abogado ve sus asignadas)
    public $filtroAtencion = 'todos'; // todos|pendiente|atendida|convertida
    public $filtroPago = 'todos';     // todos|pendiente|pagada|en_facturacion|facturada|no_factura
    public $soloMias = true;
    public $esPanelAbogado = false; // true cuando se entra por "Mis consultas"

    public $abogados = [];

    public function mount()
    {
        $this->materias = Materia::orderBy('nombre', 'asc')->get();
        // Abogados = usuarios con perfil Abogado activos
        $this->abogados = \App\Models\User::where('profile', 'Abogado')->where('status', 'ACTIVE')
            ->orderBy('name', 'asc')->get();
        // Panel propio del abogado: solo sus asignadas, sin alta de consultas
        if (request()->route() && request()->route()->getName() === 'mis-consultas') {
            $this->esPanelAbogado = true;
            $this->soloMias = true;
        }
    }

    private function esAdmin()
    {
        $u = auth()->user();
        if (!$u) return false;
        if (isset($u->profile) && $u->profile === 'Admin') return true;
        if (method_exists($u, 'hasRole') && $u->hasRole('Admin')) return true;
        return false;
    }

    // Admin, recepción o el abogado asignado (o consulta sin asignar) pueden operarla
    private function puedeOperar(Consulta $consulta)
    {
        if ($this->esAdmin()) return true;
        if (auth()->user()->can('menu_consultas')) return true;
        if (!$consulta->abogado_id) return true;
        return (int) $consulta->abogado_id === (int) auth()->id();
    }

    // Asistente/admin: datos y cobros. Abogado: solo notas y atención.
    private function puedeAdministrar()
    {
        if ($this->esAdmin()) return true;
        return auth()->user()->can('menu_facturar');
    }

    // El abogado asignado puede editar; el admin puede consultar las notas
    // cuando la consulta ya está bloqueada/atendida. Recepción no las ve.
    // Solo en edición (no al crear).
    private function esAsistente()
    {
        $u = auth()->user();
        if (!$u) return false;
        if (isset($u->profile) && $u->profile === 'Asistente') return true;
        if (method_exists($u, 'hasRole') && $u->hasRole('Asistente')) return true;
        return false;
    }

    private function esAbogadoAsignado(Consulta $consulta)
    {
        return !$this->esAdmin()
            && $this->esAbogado()
            && $consulta->abogado_id
            && (int) $consulta->abogado_id === (int) auth()->id();
    }

    private function puedeRegistrarPago(): bool
    {
        return $this->puedeAdministrar()
            && auth()->user()->can('marcar_pagada_consulta');
    }

    private function hayAsistenteActivo(): bool
    {
        return \App\Models\User::where('status', 'ACTIVE')
            ->where(function ($q) {
                $q->where('profile', 'Asistente')
                    ->orWhereHas('roles', fn($r) => $r->where('name', 'Asistente'));
            })
            ->exists();
    }

    private function puedeFacturarConsulta(): bool
    {
        if (!$this->puedeAdministrar() || auth()->user()->cannot('facturar_consulta')) {
            return false;
        }

        if ($this->esAsistente()) {
            return true;
        }

        return $this->esAdmin() && !$this->hayAsistenteActivo();
    }

    private function puedeVerNotas()
    {
        if (!$this->selected_id) return false;
        if ($this->esAdmin()) return (bool) $this->soloLectura;
        if (!$this->esAbogado()) return false;
        return $this->abogado_id && (int) $this->abogado_id === (int) auth()->id();
    }

    // Perfil abogado (por campo profile o rol Spatie). Atender, notas y
    // convertir exigen este perfil ADEMÁS de la asignación.
    private function esAbogado($user = null)
    {
        $u = $user ?: auth()->user();
        if (!$u) return false;
        if (isset($u->profile) && $u->profile === 'Abogado') return true;
        if (method_exists($u, 'hasRole') && $u->hasRole('Abogado')) return true;
        return false;
    }

    public function updatedSearchCustomer($value)
    {
        $this->customer_id = null;
        $this->showDropdown = true;
        if (strlen($value) > 0) {
            $this->customers = Customer::where('businame', 'like', "%{$value}%")
                ->orWhere('valueidenti', 'like', "%{$value}%")
                ->orderBy('businame', 'asc')->limit(5)->get();
        } else {
            $this->customers = [];
        }
    }

    public function selectCustomer($id, $name)
    {
        $this->customer_id = $id;
        $this->cliente_nombre = $name;
        $this->searchCustomer = $name;
        $this->customers = [];
        $this->showDropdown = false;
    }

    public function updatedMateriaId($value)
    {
        $this->procedimientos = Procedimiento::where('materia_id', $value)->orderBy('nombre', 'asc')->get();
        $this->procedimiento_id = null;
        $this->asunto_id = null;
        $this->asuntos = [];
    }

    public function updatedProcedimientoId($value)
    {
        $this->asuntos = Asunto::where('procedimiento_id', $value)->orderBy('nombre', 'asc')->get();
        $this->asunto_id = null;
    }

    // Autollenado según condición de pago elegida por recepción
    public function updatedEstadoPago($value)
    {
        if ($value === 'no_factura') {
            $this->costo = 0;
            $this->fecha_pago = null;
            $this->metodo_pago = 'No se cobra';
            $this->facturar_ahora = false;
        }
        if ($value === 'pendiente') {
            // Los datos del cobro se llenan cuando se pague (botón $ o edición)
            $this->fecha_pago = null;
            $this->metodo_pago = 'Efectivo';
            $this->facturar_ahora = false;
        }
        if ($value === 'pagada' && !$this->fecha_pago) {
            $this->fecha_pago = now()->toDateString();
        }
    }

    public function render()
    {
        if ($this->esPanelAbogado) {
            $this->soloMias = true; // el panel propio siempre filtra por asignadas
        }
        // Recepción (admin o menu_consultas) ve TODAS. Solo el abogado
        // puro (sin menu_consultas) queda acotado a sus asignadas.
        $veTodas = $this->esAdmin() || auth()->user()->can('menu_consultas');
        $esAbogado = $this->esAbogado() && !$this->esAdmin();
        $q = Consulta::with(['customer', 'asunto.procedimiento.materia', 'abogado', 'juicio', 'pagoRegistradoPor']);

        // Solo filtrar por abogado si NO es admin y no ve todas, O si es abogado con soloMias
        // Admin nunca filtra por sus propias consultas (no tiene asignadas)
        if (!$veTodas || ($esAbogado && $this->soloMias)) {
            $q->where('abogado_id', auth()->id());
        }

        if ($this->filtroAtencion !== 'todos') {
            $q->where('estado_atencion', $this->filtroAtencion);
        }
        if ($this->filtroPago !== 'todos') {
            $q->where('estado_pago', $this->filtroPago);
        }

        if (strlen(trim($this->search)) > 0) {
            $s = trim($this->search);
            $q->where(function ($qq) use ($s) {
                $qq->whereHas('customer', function ($c) use ($s) {
                    $c->where('businame', 'like', "%{$s}%")
                      ->orWhere('valueidenti', 'like', "%{$s}%");
                })->orWhereHas('asunto', function ($a) use ($s) {
                    $a->where('nombre', 'like', "%{$s}%");
                });
            });
        }

        $info = $q->orderBy('id', 'desc')->paginate($this->pagination);

        $base = Consulta::query();
        // Solo filtrar por abogado si NO es admin y no ve todas, O si es abogado con soloMias
        if (!$veTodas || ($esAbogado && $this->soloMias)) {
            $base->where('abogado_id', auth()->id());
        }
        if ($this->filtroAtencion !== 'todos') {
            $base->where('estado_atencion', $this->filtroAtencion);
        }
        // Cuadros de cuadre: facturadas vs no facturadas (conteo + valores)
        $totales = [
            'facturadas_n'     => (clone $base)->where('estado_pago', 'facturada')->count(),
            'facturadas_valor' => (clone $base)->where('estado_pago', 'facturada')->sum('costo'),
            'nofacturadas_n'     => (clone $base)->where('estado_pago', '!=', 'facturada')->count(),
            'nofacturadas_valor' => (clone $base)->where('estado_pago', '!=', 'facturada')->sum('costo'),
        ];

        $puedeEntrar = $this->esPanelAbogado
            ? auth()->user()->can('menu_mis_consultas')
            : auth()->user()->can('menu_consultas');

        return view('livewire.consultas.component', [
            'consultas' => $info,
            'puedeAdministrar' => $this->puedeAdministrar(),
            'puedeVerNotas' => $this->puedeVerNotas(),
            'puedeRegistrarPago' => $this->puedeRegistrarPago(),
            'puedeFacturarConsulta' => $this->puedeFacturarConsulta(),
            'esAdmin' => $this->esAdmin(),
            'esAsistente' => $this->esAsistente(),
            'esAbogado' => $esAbogado,
            'puedeEntrar' => $puedeEntrar,
            'totales' => $totales,
        ])->layout('layouts.theme.app');
    }

    public function noty($msg, $eventName = 'noty', $reset = true, $action = "")
    {
        $this->dispatchBrowserEvent($eventName, ['msg' => $msg, 'type' => 'success', 'action' => $action]);
        if ($reset) $this->resetUI();
    }

    public function addNew()
    {
        if (!$this->puedeAdministrar()) return; // el abogado no crea consultas
        if (!app(\App\Services\CatalogoProcesalService::class)->completo()) {
            $this->dispatchBrowserEvent('noty', ['msg' => \App\Services\CatalogoProcesalService::MENSAJE_VACIO, 'type' => 'error', 'action' => '']);
            return;
        }
        $this->resetForm();
        $this->fecha_pago = now()->toDateString();
        $this->form = true;
        $this->action = 'Agregar';
    }

    public function CloseModal()
    {
        $this->resetForm();
        $this->form = false;
        $this->noty(null, 'close-modal');
    }

    public function resetUI()
    {
        $this->resetPage();
        $this->resetValidation();
        $this->resetForm();
        $this->form = false;
    }

    private function resetForm()
    {
        $this->resetValidation();
        $this->reset([
            'customer_id', 'asunto_id', 'abogado_id', 'costo', 'notas',
            'estado_pago', 'estado_atencion', 'selected_id',
            'materia_id', 'procedimiento_id', 'searchCustomer',
            'cliente_nombre', 'customers', 'showDropdown',
            'fecha_pago', 'metodo_pago', 'comprobante', 'comprobante_actual', 'facturar_ahora', 'soloLectura',
        ]);
        $this->costo = 0;
        $this->estado_pago = 'pendiente';
        $this->estado_atencion = 'pendiente';
        $this->metodo_pago = 'Efectivo';
        $this->facturar_ahora = false;
        $this->procedimientos = [];
        $this->asuntos = [];
        $this->action = 'Listado';
    }

    // Asistente: crea la consulta CON su condición de pago (el abogado no interviene aquí)
    public function Store()
    {
        if (!$this->puedeAdministrar()) return;
        if (!$this->selected_id && auth()->user()->cannot('crear_consulta')) return;
        if ($this->selected_id && auth()->user()->cannot('editar_datos_consulta')) return;
        $anterior = $this->selected_id ? Consulta::find($this->selected_id) : null;
        $esAbogadoAsignado = $anterior && $this->esAbogadoAsignado($anterior);

        if ($anterior && $anterior->estaBloqueada()) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'La consulta ya fue atendida o facturada; no se puede modificar. Solo puede consultar el detalle.', 'type' => 'error', 'action' => '']);
            return;
        }

        if ($esAbogadoAsignado) {
            if (in_array($anterior->estado_atencion, ['atendida', 'convertida'], true)) {
                $this->dispatchBrowserEvent('noty', ['msg' => 'La consulta ya fue atendida; solo puede consultar el detalle.', 'type' => 'error', 'action' => '']);
                return;
            }
            $this->validate(['notas' => 'nullable|string']);
            if ($this->estado_atencion === 'atendida' && !Consulta::notasTienenTexto($this->notas)) {
                $this->dispatchBrowserEvent('noty', ['msg' => 'Para marcar la consulta como atendida debe escribir notas.', 'type' => 'error', 'action' => '']);
                return;
            }
        }

        $this->validate(array_merge(Consulta::rules(), [
            'comprobante' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]), Consulta::$messages);

        // Si no es efectivo, el comprobante es obligatorio (transferencia, tarjeta u otro)
        if ($this->estado_pago === 'pagada' && $this->metodo_pago !== 'Efectivo'
            && !$this->comprobante && !($anterior->comprobante_ruta ?? null)) {
            $this->addError('comprobante', 'Adjunte el comprobante de la transferencia/pago.');
            return;
        }

        $ruta = null;
        if ($this->comprobante) {
            $ruta = $this->comprobante->store(
                app(\App\Services\JuicioStorageService::class)->consultas($this->selected_id ?: 'nueva'),
                'public'
            );
        }

        $datos = [
            'customer_id' => $this->customer_id,
            'asunto_id'   => $this->asunto_id,
            'abogado_id'  => $this->abogado_id ?: null,
            'costo'       => $this->estado_pago === 'no_factura' ? 0 : $this->costo,
            'estado_pago' => $this->estado_pago,
            'fecha_pago'  => $this->estado_pago === 'pagada' ? ($this->fecha_pago ?: now()->toDateString()) : null,
            'metodo_pago' => $this->estado_pago === 'pagada' ? $this->metodo_pago : ($this->estado_pago === 'no_factura' ? 'No se cobra' : null),
            'comprobante_ruta' => $ruta ?: ($anterior->comprobante_ruta ?? null),
        ];
        if ($esAbogadoAsignado) {
            $datos['notas'] = $this->notas;
        }

        if ($this->puedeAdministrar() && in_array($this->estado_pago, ['pagada', 'no_factura'], true)) {
            $datos['pago_registrado_por'] = auth()->id();
            $datos['pago_registrado_en'] = now();
        }

        $consulta = Consulta::updateOrCreate(['id' => $this->selected_id], $datos);

        if ($this->puedeAdministrar() && in_array($consulta->estado_pago, ['pagada', 'no_factura'], true)) {
            $this->auditarPago($consulta, 'formulario');
        }

        // Al editar, solo el abogado asignado puede persistir el estado de atención.
        // Nunca se puede marcar 'convertida' desde este formulario.
        if ($esAbogadoAsignado && in_array($this->estado_atencion, ['pendiente', 'atendida'])) {
            $consulta->estado_atencion = $this->estado_atencion;
            if ($this->estado_atencion === 'atendida' && !$consulta->fecha_atencion) {
                $consulta->fecha_atencion = now();
            }
            $consulta->save();
        }

        $msg = $this->selected_id > 0 ? 'Consulta actualizada' : 'Consulta registrada';

        // Si al crear marcó pagada + facturar ahora, ir al carrito visible
        if (!$this->selected_id && $consulta->estado_pago === 'pagada' && $this->facturar_ahora) {
            if (!$this->puedeFacturarConsulta()) {
                $this->dispatchBrowserEvent('noty', ['msg' => 'La facturación de consultas la realiza el asistente activo.', 'type' => 'error', 'action' => '']);
                return;
            }

            $idNueva = $consulta->id;
            $this->resetForm();
            $this->form = false;
            return redirect()->route('facturas', ['consulta_id' => $idNueva]);
        }

        $this->resetForm();
        $this->form = false;
        $this->dispatchBrowserEvent('noty', ['msg' => $msg, 'type' => 'success', 'action' => '']);
    }

    // Descarga del comprobante de pago (solo recepción; el abogado no ve cobros)
    public function descargarComprobante($id)
    {
        if (!$this->puedeAdministrar()) return;
        $consulta = Consulta::find($id ?: $this->selected_id);
        if (!$consulta || !$consulta->comprobante_ruta) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'Esta consulta no tiene comprobante cargado.', 'type' => 'error', 'action' => '']);
            return;
        }
        if (!\Storage::disk('public')->exists($consulta->comprobante_ruta)) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'El archivo ya no existe en el servidor.', 'type' => 'error', 'action' => '']);
            return;
        }
        $ext = strtolower(pathinfo($consulta->comprobante_ruta, PATHINFO_EXTENSION));
        return \Storage::disk('public')->download($consulta->comprobante_ruta, 'comprobante-consulta-' . $consulta->id . '.' . $ext);
    }

    // Abogado asignado: solo guarda notas y estado de atención. Nunca toca pagos ni datos.
    public function guardarNotas()
    {
        $consulta = Consulta::find($this->selected_id);
        if (!$consulta) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'La consulta ya no existe. Recargue la página.', 'type' => 'error', 'action' => '']);
            return;
        }
        if ($this->esAdmin() || !$this->esAbogado()) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'Solo un usuario con perfil de abogado puede guardar notas.', 'type' => 'error', 'action' => '']);
            return;
        }
        if (!$consulta->abogado_id || (int) $consulta->abogado_id !== (int) auth()->id()) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'Solo el abogado asignado puede guardar notas y marcar la atención.', 'type' => 'error', 'action' => '']);
            return;
        }
        if (auth()->user()->cannot('guardar_notas_consulta')) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'Su perfil no tiene permiso para guardar notas.', 'type' => 'error', 'action' => '']);
            return;
        }
        if (in_array($consulta->estado_atencion, ['atendida', 'convertida'], true)) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'La consulta ya fue atendida; solo puede consultar el detalle.', 'type' => 'error', 'action' => '']);
            return;
        }
        $this->validate(['notas' => 'nullable|string']);
        if ($this->estado_atencion === 'atendida' && !Consulta::notasTienenTexto($this->notas)) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'Para marcar la consulta como atendida debe escribir notas.', 'type' => 'error', 'action' => '']);
            return;
        }
        $consulta->notas = $this->notas;
        if (in_array($this->estado_atencion, ['pendiente', 'atendida'])) {
            $consulta->estado_atencion = $this->estado_atencion;
            if ($this->estado_atencion === 'atendida' && !$consulta->fecha_atencion) {
                $consulta->fecha_atencion = now();
            }
        }
        $consulta->save();
        $this->dispatchBrowserEvent('set-consulta-editor-content', ['content' => $this->notas ?? '']);
        if ($consulta->estado_atencion === 'atendida') {
            $this->soloLectura = true;
            $this->action = 'Detalle';
            $this->dispatchBrowserEvent('noty', ['msg' => 'Consulta atendida. Ahora solo puede consultar el detalle.', 'type' => 'success', 'action' => '']);
            return;
        }
        $this->dispatchBrowserEvent('noty', ['msg' => 'Notas y estado de atención guardados.', 'type' => 'success', 'action' => '']);
    }

    public function Edit($id)
    {
        $consulta = Consulta::with(['customer', 'asunto.procedimiento'])->find($id);
        if (!$consulta) return;
        if (!$this->puedeOperar($consulta)) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'No tiene permiso para ver esta consulta.', 'type' => 'success', 'action' => '']);
            return;
        }

        $esAbogadoAsignado = $this->esAbogadoAsignado($consulta);
        $soloLectura = $consulta->estaBloqueada();

        $this->selected_id = $consulta->id;
        $this->customer_id = $consulta->customer_id;
        $this->cliente_nombre = $consulta->customer->businame ?? '';
        $this->searchCustomer = $this->cliente_nombre;
        $this->asunto_id = $consulta->asunto_id;
        $this->abogado_id = $consulta->abogado_id;
        $this->costo = $consulta->costo;
        $this->estado_pago = $consulta->estado_pago;
        $this->estado_atencion = $consulta->estado_atencion;
        $this->fecha_pago = $consulta->fecha_pago ? $consulta->fecha_pago->format('Y-m-d') : null;
        $this->metodo_pago = $consulta->metodo_pago ?: 'Efectivo';
        $this->comprobante_actual = $consulta->comprobante_ruta;

        // Cadena jerárquica para que el asunto quede seleccionado
        $this->procedimiento_id = $consulta->asunto->procedimiento_id ?? null;
        $this->materia_id = $consulta->asunto->procedimiento->materia_id ?? null;
        if ($this->materia_id) {
            $this->procedimientos = Procedimiento::where('materia_id', $this->materia_id)->orderBy('nombre', 'asc')->get();
        }
        if ($this->procedimiento_id) {
            $this->asuntos = Asunto::where('procedimiento_id', $this->procedimiento_id)->orderBy('nombre', 'asc')->get();
        }

        $this->soloLectura = $soloLectura;
        $puedeVerNotas = $esAbogadoAsignado || ($this->esAdmin() && $soloLectura);
        $this->notas = $puedeVerNotas ? $consulta->notas : null;
        $this->action = $soloLectura ? 'Detalle' : 'Editar';
        $this->form = true;
        if ($puedeVerNotas) {
            $this->dispatchBrowserEvent('set-consulta-editor-content', ['content' => $this->notas ?? '']);
        }
    }

    // Abogado atiende la consulta
    public function atender($id)
    {
        $consulta = Consulta::find($id);
        if (!$consulta) return;
        if ($this->esAdmin() || !$this->esAbogado() || !$consulta->abogado_id || (int) $consulta->abogado_id !== (int) auth()->id()) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'Solo el abogado asignado a esta consulta puede marcarla como atendida.', 'type' => 'error', 'action' => '']);
            return;
        }
        if (auth()->user()->cannot('atender_consulta')) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'Su perfil no tiene permiso para atender consultas.', 'type' => 'error', 'action' => '']);
            return;
        }
        if ($consulta->estado_atencion !== 'pendiente') {
            $this->dispatchBrowserEvent('noty', ['msg' => 'La consulta ya fue atendida; solo puede consultar el detalle.', 'type' => 'error', 'action' => '']);
            return;
        }
        if (!Consulta::notasTienenTexto($consulta->notas)) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'Para marcar la consulta como atendida debe escribir notas.', 'type' => 'error', 'action' => '']);
            return;
        }
        $consulta->estado_atencion = 'atendida';
        $consulta->fecha_atencion = now();
        $consulta->save();

        $this->dispatchBrowserEvent('noty', ['msg' => 'Consulta marcada como atendida.', 'type' => 'success', 'action' => '']);
    }

    public function abrirPago($id)
    {
        $consulta = Consulta::with(['customer', 'asunto'])->find($id);

        if (!$consulta || !$this->puedeRegistrarPago()) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'No tiene permiso para registrar pagos.', 'type' => 'error', 'action' => '']);
            return;
        }

        if ($consulta->estado_pago !== 'pendiente' || $consulta->factura_id) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'Solo se puede registrar el pago de consultas pendientes y sin factura.', 'type' => 'error', 'action' => '']);
            return;
        }

        $this->pagoConsultaId = $consulta->id;
        $this->pagoConsultaInfo = $consulta;
        $this->pagoMetodo = $consulta->metodo_pago ?: 'Efectivo';
        $this->pagoFecha = $consulta->fecha_pago
            ? $consulta->fecha_pago->format('Y-m-d')
            : now()->toDateString();
        $this->pagoComprobanteActual = $consulta->comprobante_ruta;
        $this->pagoComprobante = null;
        $this->resetValidation();
        $this->pagoModalOpen = true;
    }

    public function cerrarPago()
    {
        $this->pagoModalOpen = false;
        $this->pagoConsultaId = null;
        $this->pagoConsultaInfo = null;
        $this->pagoComprobante = null;
        $this->pagoComprobanteActual = null;
        $this->resetValidation();
    }

    public function guardarPago()
    {
        $this->validate([
            'pagoMetodo' => 'required|in:Efectivo,Transferencia,Tarjeta,Otro',
            'pagoFecha' => 'required|date',
            'pagoComprobante' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'pagoMetodo.required' => 'Seleccione el método de pago.',
            'pagoFecha.required' => 'Indique la fecha de pago.',
            'pagoComprobante.mimes' => 'El comprobante debe ser PDF, JPG, JPEG o PNG.',
            'pagoComprobante.max' => 'El comprobante no debe superar 5 MB.',
        ]);

        $consulta = Consulta::find($this->pagoConsultaId);

        if (!$consulta || !$this->puedeRegistrarPago()) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'No tiene permiso para registrar pagos.', 'type' => 'error', 'action' => '']);
            return;
        }

        if ($consulta->estado_pago !== 'pendiente' || $consulta->factura_id) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'La consulta ya no admite registrar pago.', 'type' => 'error', 'action' => '']);
            return;
        }

        if ($this->pagoMetodo !== 'Efectivo' && !$this->pagoComprobante && !$consulta->comprobante_ruta) {
            $this->addError('pagoComprobante', 'Adjunte el comprobante para pagos que no sean en efectivo.');
            return;
        }

        $ruta = $consulta->comprobante_ruta;
        if ($this->pagoComprobante) {
            $ruta = $this->pagoComprobante->store(
                app(\App\Services\JuicioStorageService::class)->consultas($consulta->id),
                'public'
            );
        }

        $consulta->update([
            'estado_pago' => 'pagada',
            'fecha_pago' => $this->pagoFecha,
            'metodo_pago' => $this->pagoMetodo,
            'comprobante_ruta' => $ruta,
            'pago_registrado_por' => auth()->id(),
            'pago_registrado_en' => now(),
        ]);

        $this->auditarPago($consulta, 'pagada');

        $this->cerrarPago();
        $this->dispatchBrowserEvent('noty', ['msg' => 'Pago registrado correctamente.', 'type' => 'success', 'action' => '']);
    }

    // Correcciones de caja (admin y asistente con permiso)
    public function marcarNoFactura($id)
    {
        $consulta = Consulta::find($id);
        if (!$consulta || !$this->puedeRegistrarPago()) return;
        if ($consulta->estado_pago !== 'pendiente' || $consulta->factura_id) return;
        $consulta->update([
            'estado_pago' => 'no_factura',
            'metodo_pago' => 'No se cobra',
            'fecha_pago' => null,
            'pago_registrado_por' => auth()->id(),
            'pago_registrado_en' => now(),
        ]);
        $this->auditarPago($consulta, 'no_factura');
        $this->dispatchBrowserEvent('noty', ['msg' => 'Consulta marcada como no se cobra.', 'type' => 'success', 'action' => '']);
    }

    // Ir al carrito de Facturación con la consulta precargada (visible: puede
    // cambiar de cliente ahí; si cancela/vacía el carrito no queda ningún rastro
    // y el botón de facturar sigue disponible porque aún no hay borrador).
    public function irAFacturar($id)
    {
        $consulta = Consulta::find($id);
        if (!$consulta) return;

        if (!$this->puedeFacturarConsulta()) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'No tiene permiso para facturar consultas o el despacho ya cuenta con un asistente activo.', 'type' => 'error', 'action' => '']);
            return;
        }

        if ($consulta->estado_pago !== 'pagada' || $consulta->factura_id) return;

        return redirect()->route('facturas', ['consulta_id' => $consulta->id]);
    }

    // Registro rápido de caja: pendiente -> pagada (sin comprobante).
    public function marcarPagada($id)
    {
        $consulta = Consulta::find($id);
        if (!$consulta || !$this->puedeRegistrarPago()) return;
        if ($consulta->estado_pago !== 'pendiente' || $consulta->factura_id) return;

        $consulta->update([
            'estado_pago' => 'pagada',
            'fecha_pago' => $consulta->fecha_pago ?: now()->toDateString(),
            'metodo_pago' => $consulta->metodo_pago ?: 'Efectivo',
            'pago_registrado_por' => auth()->id(),
            'pago_registrado_en' => now(),
        ]);

        $this->auditarPago($consulta, 'pagada_rapida');
        $this->dispatchBrowserEvent('noty', ['msg' => 'Consulta marcada como pagada.', 'type' => 'success', 'action' => '']);
    }

    // Envío automático a facturación: crea borrador (sin autorizar SRI) + detalle y lo vincula
    public function enviarFacturacion($id)
    {
        $consulta = Consulta::with('customer', 'asunto')->find($id);
        if (!$consulta) return;

        if (!$this->puedeFacturarConsulta()) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'No tiene permiso para facturar consultas o el despacho ya cuenta con un asistente activo.', 'type' => 'error', 'action' => '']);
            return;
        }

        if ($consulta->estado_pago === 'facturada' || $consulta->factura_id) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'La consulta ya fue facturada.', 'type' => 'success', 'action' => '']);
            return;
        }
        if ((float) $consulta->costo <= 0) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'Defina un costo mayor a 0 antes de facturar.', 'type' => 'success', 'action' => '']);
            return;
        }
        // Tope SRI consumidor final
        if (($consulta->customer->valueidenti ?? '') === '9999999999999' && (float) $consulta->costo > 50) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'Consumidor final no puede superar $50. Registre los datos del cliente.', 'type' => 'success', 'action' => '']);
            return;
        }

        DB::beginTransaction();
        try {
            $categoria = Category::first();
            $producto = Product::firstOrCreate(
                ['code' => 'SERV-CONSULTA'],
                [
                    'name' => 'Servicio de consulta legal',
                    'price' => (float) $consulta->costo,
                    'category_id' => $categoria ? $categoria->id : 1,
                    'es_servicio' => 1,
                    'stock' => 0,
                ]
            );
            // Auto-reparación: el servicio siempre lleva IVA 0% (base = costo).
            // Si alguien se lo quitó en el catálogo, se repone solo.
            $iva0 = \App\Models\Impuesto::where('codigo', '2')->where('codigo_porcentaje', 0)->first();
            if ($iva0) {
                $producto->impuestos()->syncWithoutDetaching([$iva0->id]);
            }

            $tmp = new Factura();
            $factura = Factura::create([
                'secuencial'    => $tmp->secuencial('01'),
                'codDoc'        => '01',
                'claveAcceso'   => (new Factura())->claveAcceso('01'),
                'customer_id'   => $consulta->customer_id,
                'user_id'       => auth()->id(),
                'subtotal'      => (float) $consulta->costo,
                'descuento'     => 0,
                'total'         => (float) $consulta->costo,
                'formaPago'     => '01',
            ]);

            DetalleFactura::create([
                'factura_id'     => $factura->id,
                'product_id'     => $producto->id,
                'cantidad'       => 1,
                'descripcion'    => 'Consulta legal #' . $consulta->id . ' - ' . ($consulta->asunto->nombre ?? '') . ' - ' . ($consulta->customer->businame ?? ''),
                'precioUnitario' => (float) $consulta->costo,
                'descuento'      => 0,
                'total'          => (float) $consulta->costo,
            ]);

            $consulta->factura_id = $factura->id;
            $consulta->estado_pago = 'en_facturacion'; // pasa a 'facturada' solo al autorizar el SRI
            $consulta->save();

            DB::commit();
            $this->dispatchBrowserEvent('noty', ['msg' => 'Borrador de factura #' . $factura->id . ' creado. Revíselo y emítalo en Facturación.', 'type' => 'success', 'action' => '']);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error enviando consulta a facturación: ' . $e->getMessage());
            $this->dispatchBrowserEvent('noty', ['msg' => 'Error al facturar: ' . $e->getMessage(), 'type' => 'success', 'action' => '']);
        }
    }

    // Emitir al SRI el borrador de una consulta (mismo pipeline que Facturas::storeSale)
    public function emitirFacturaConsulta($consultaId)
    {
        $consulta = Consulta::with(['customer', 'asunto'])->find($consultaId);
        if (!$consulta || !$consulta->factura_id) return;
        if (!$this->puedeFacturarConsulta()) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'No tiene permiso para emitir facturas o el despacho ya cuenta con un asistente activo.', 'type' => 'error', 'action' => '']);
            return;
        }
        $factura = Factura::find($consulta->factura_id);
        if (!$factura) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'El borrador ya no existe.', 'type' => 'error', 'action' => '']);
            return;
        }
        if ($factura->numeroAutorizacion) {
            $consulta->estado_pago = 'facturada';
            $consulta->save();
            $this->dispatchBrowserEvent('noty', ['msg' => 'La factura ya estaba autorizada.', 'type' => 'success', 'action' => '']);
            return;
        }
        $customer = $factura->customer;
        if (!$customer) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'La factura no tiene cliente válido.', 'type' => 'error', 'action' => '']);
            return;
        }
        // Pre-validación: sin impuesto el SRI rechaza la estructura (antes de intentarlo)
        $prodChequeo = \App\Models\Product::where('code', 'SERV-CONSULTA')->first();
        if (!$prodChequeo || $prodChequeo->impuestos()->count() < 1) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'El servicio de consulta no tiene impuesto configurado. Avise al administrador.', 'type' => 'error', 'action' => '']);
            return;
        }

        try {
            // Si otro comprobante tomó el secuencial mientras tanto, regenerarlo
            $choca = Factura::where('secuencial', $factura->secuencial)
                ->where('codDoc', $factura->codDoc)
                ->where('id', '!=', $factura->id)
                ->whereNull('deleted_at')->exists();
            if ($choca) {
                $factura->secuencial = (new Factura())->secuencial($factura->codDoc);
                $factura->claveAcceso = (new Factura())->claveAcceso($factura->codDoc);
                $factura->save();
            }

            $tipeIDenti = ($customer->typeidenti == 'ruc') ? '04' : '05';
            $items = [];
            foreach ($factura->detalles as $det) {
                $prod = \App\Models\Product::find($det->product_id);
                $taxes = [];
                if ($prod && $prod->impuestos) {
                    foreach ($prod->impuestos as $tax) {
                        $taxes[] = [
                            'nombre' => $tax->nombre,
                            'codigo' => $tax->codigo,
                            'codigo_porcentaje' => $tax->codigo_porcentaje,
                            'porcentaje' => (float) $tax->porcentaje,
                        ];
                    }
                }
                $items[] = [
                    'id' => $det->product_id,
                    'name' => $det->descripcion,
                    'qty' => $det->cantidad,
                    'price' => $det->precioUnitario,
                    'descuento' => $det->descuento,
                    'impuestos' => $taxes,
                ];
            }

            $xmlService = app(\App\Services\XmlGeneratorService::class);
            $signatureService = app(\App\Services\SignatureService::class);
            $sriService = app(\App\Services\SriSoapService::class);

            $xmlFile = $xmlService->generate(
                $factura->id, $tipeIDenti, $customer->businame, $customer->valueidenti,
                $customer->address, $factura->subtotal, $factura->descuento, $factura->total,
                $items, $factura->secuencial, $factura->claveAcceso,
                $factura->impuestos->toArray(), $factura->empresa(),
                $factura->created_at->format('d/m/Y'), $factura->formaPago
            );
            $signedXmlObj = $signatureService->firmarFactura($xmlFile, $factura->id, $factura->empresa());
            $sriService->enviarAlSri($signedXmlObj, $factura->id);
            $authResponse = $sriService->consultarAutorizacion($signedXmlObj, $factura->id);

            if (isset($authResponse['estado']) && $authResponse['estado'] == 'AUTORIZADO') {
                $factura->fechaAutorizacion = \Carbon\Carbon::now();
                $factura->numeroAutorizacion = $authResponse['numeroAutorizacion'];
                $factura->save();
                $consulta->estado_pago = 'facturada';
                $consulta->save();
                try {
                    $pdfController = new \App\Http\Controllers\PdfController();
                    $pdfController->generatePdf($factura, false);
                    \App\Jobs\SendInvoiceEmail::dispatchSync($factura);
                } catch (\Exception $e) {
                    \Log::error('Error enviando correo factura consulta: ' . $e->getMessage());
                }
                $this->dispatchBrowserEvent('noty', ['msg' => 'FACTURA AUTORIZADA POR EL SRI', 'type' => 'success', 'action' => '']);
            } else {
                $estado = $authResponse['estado'] ?? 'DESCONOCIDO';
                $this->dispatchBrowserEvent('noty', ['msg' => 'Factura enviada pero NO AUTORIZADA aún. Estado: ' . $estado . '. Revise Reprocesar.', 'type' => 'error', 'action' => '']);
            }
        } catch (\Exception $e) {
            \Log::error('Error emitiendo borrador consulta #' . $consulta->id . ': ' . $e->getMessage());
            $this->dispatchBrowserEvent('noty', ['msg' => 'Error al emitir: ' . $e->getMessage(), 'type' => 'error', 'action' => '']);
        }
    }

    // Conversión a juicio: crea carátula (asunto + actor + abogado) y vincula juicio_id
    public function convertirAJuicio($id)
    {
        $consulta = Consulta::with(['customer', 'asunto'])->find($id);
        if (!$consulta) return;
        if (!$this->esAdmin() || auth()->user()->cannot('convertir_consulta')) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'Solo el admin puede convertir consultas en juicio.', 'type' => 'error', 'action' => '']);
            return;
        }
        if ($consulta->estado_atencion === 'convertida' || $consulta->juicio_id) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'La consulta ya fue convertida en juicio.', 'type' => 'success', 'action' => '']);
            return;
        }

        DB::beginTransaction();
        try {
            $estadoInicial = EstadoProcesal::orderBy('id', 'asc')->first();
            if (!$estadoInicial) {
                throw new \Exception(\App\Services\CatalogoProcesalService::MENSAJE_VACIO);
            }

            // Código temporal único (la carátula exige cod_satje único al editar)
            $juicio = Juicio::create([
                'cod_satje'          => 'CONS-' . $consulta->id . '-' . now()->format('Ymd'),
                'asunto_id'          => $consulta->asunto_id,
                'estado_procesal_id' => $estadoInicial->id,
                'fecha_inicio'       => now()->toDateString(),
                'prioridad'          => 'Media',
            ]);

            $instancia = app(\App\Services\JuicioInstanciaService::class)->crearInicial($juicio, [
                'tipo_instancia_codigo' => 'PRIMERA_INSTANCIA',
                'dependencia_id' => null,
                'estado_procesal_id' => $estadoInicial->id,
                'fecha_ingreso' => now()->toDateString(),
            ]);
            $instanciaId = $instancia->id;
            $juicio->refresh();

            // Cliente de la consulta -> actor de la carátula, marcado como cliente del despacho
            if (!$juicio->participantes()->where('customer_id', $consulta->customer_id)->exists()) {
                $juicio->participantes()->attach($consulta->customer_id, ['rol' => 'actor', 'es_cliente' => true]);
            } else {
                $juicio->participantes()->updateExistingPivot($consulta->customer_id, ['es_cliente' => true]);
            }

                 // Abogado de la consulta -> patrocinador de la carátula (nunca en cero)
            $idAbogado = $consulta->abogado_id ?: auth()->id();
            $consulta->abogado_id = $consulta->abogado_id ?: auth()->id();
            $juicio->abogados()->attach($idAbogado, ['rol_en_juicio' => 'Abogado Patrocinador', 'juicio_instancia_id' => $instanciaId]);

            // Comprobante de la consulta -> gestor documental del juicio nuevo
            if ($consulta->comprobante_ruta) {
                $tipoComprobante = \App\Models\TipoDocumento::where('codigo', 'comprobante')->value('id');
                $documentoComprobante = new Documento();
                $documentoComprobante->fill([
                    'juicio_id' => $juicio->id,
                    'juicio_instancia_id' => $instanciaId,
                    'tipo_documento_id' => $tipoComprobante,
                    'estado_procesal_id' => $juicio->estado_procesal_id,
                    'origen_tipo' => 'Consulta',
                    'origen_id' => $consulta->id,
                    'nombre' => 'Comprobante consulta #' . $consulta->id,
                    'descripcion' => 'Comprobante de pago de la consulta convertida en juicio.',
                    'fecha_documento' => now()->toDateString(),
                    'ruta_archivo' => $consulta->comprobante_ruta,
                    'tipo_archivo' => strtolower(pathinfo($consulta->comprobante_ruta, PATHINFO_EXTENSION)),
                    'created_by' => auth()->id(),
                ]);
                $documentoComprobante->save();
                $documentoComprobante->vincularA($consulta, 'principal');
            }
            // Notas de la consulta -> primera actividad del juicio
            if (trim(strip_tags($consulta->notas ?? '')) !== '') {
                $tipo = TipoActividad::orderBy('id', 'asc')->first();
                if ($tipo) {
                    Actividad::create([
                        'juicio_id'         => $juicio->id,
                        'juicio_instancia_id' => $instanciaId,
                        'tipo_actividad_id' => $tipo->id,
                        'estado_procesal_id' => $juicio->estado_procesal_id,
                        'user_id'           => $consulta->abogado_id ?: auth()->id(),
                        'origen'            => 'Interno',
                        'fecha_actividad'   => now(),
                        'descripcion'       => 'Nota inicial de la consulta #' . $consulta->id,
                        'contenido'         => $consulta->notas,
                        'estado_firma'      => 'no_requerida',
                    ]);
                }
            }

            \App\Models\JuicioHistorialEstado::create([
                'juicio_id'          => $juicio->id,
                'juicio_instancia_id' => $instanciaId,
                'user_id'            => auth()->id(),
                'estado_procesal_id' => $juicio->estado_procesal_id,
                'tipo_movimiento'    => 'juicio_creado',
                'referencia_tipo'    => 'Consulta',
                'referencia_id'      => $consulta->id,
                'descripcion'        => 'Juicio creado desde la consulta #' . $consulta->id,
            ]);

            $consulta->estado_atencion = 'convertida';
            $consulta->fecha_atencion = $consulta->fecha_atencion ?: now();
            $consulta->juicio_id = $juicio->id;
            $consulta->save();

            DB::commit();
            $this->dispatchBrowserEvent('noty', ['msg' => 'Juicio ' . $juicio->cod_satje . ' creado. Asunto, cliente y abogado cargados en carátula.', 'type' => 'success', 'action' => '']);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error convirtiendo consulta a juicio: ' . $e->getMessage());
            $this->dispatchBrowserEvent('noty', ['msg' => 'Error al convertir: ' . $e->getMessage(), 'type' => 'success', 'action' => '']);
        }
    }

    public function destroy($id)
    {
        $consulta = Consulta::find($id);
        if (!$consulta || auth()->user()->cannot('eliminar_consulta')) return;
        if ($consulta->estaBloqueada()) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'No se puede eliminar: la consulta ya fue atendida o facturada.', 'type' => 'error', 'action' => '']);
            return;
        }
        if ($consulta->juicio_id || $consulta->factura_id) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'No se puede eliminar: ya tiene juicio o factura vinculada.', 'type' => 'success', 'action' => '']);
            return;
        }
        $consulta->delete();
        $this->dispatchBrowserEvent('noty', ['msg' => 'Consulta eliminada.', 'type' => 'success', 'action' => '']);
    }

    private function auditarPago(Consulta $consulta, string $accion): void
    {
        Log::info('[CONSULTA_PAGO]', [
            'tenant' => tenant('id'),
            'consulta_id' => $consulta->id,
            'accion' => $accion,
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name ?? null,
            'estado_pago' => $consulta->estado_pago,
            'metodo_pago' => $consulta->metodo_pago,
            'fecha_pago' => optional($consulta->fecha_pago)->toDateString(),
            'comprobante_ruta' => $consulta->comprobante_ruta,
        ]);
    }
}
