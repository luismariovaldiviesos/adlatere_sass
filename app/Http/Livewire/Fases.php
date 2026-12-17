<?php

namespace App\Http\Livewire;

use App\Models\Fase;
use App\Models\Juicio;
use App\Models\Materia;
use App\Models\TipoAccion;
use App\Models\TipoInstancia;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Fases extends Component
{
    use WithPagination, WithFileUploads;

    public $nombre = '', $materia_id, $tipo_accion_id = null, $tipo_instancia_id = null;
    public $orden = 0, $institucion_activa = '', $selected_id = 0;
    public $action = 'Listado', $componentName = 'Listado de Fases', $search, $form = false;
    private $pagination = 10;
    protected $paginationTheme = 'tailwind';

    public $tipos_accion = [], $tipos_instancia = [];

    public function render()
    {
        $this->tipos_instancia = TipoInstancia::where('activo', true)->orderBy('orden')->get();
        $this->tipos_accion = TipoAccion::with('materia')->where('activo', true)->orderBy('materia_id')->orderBy('orden')->get();

        $query = Fase::with(['materia', 'tipoAccion', 'tipoInstancia'])->withCount('estados_procesales');
        if (strlen((string) $this->search) > 0) {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('nombre', 'like', $term)
                    ->orWhereHas('materia', fn ($qm) => $qm->where('nombre', 'like', $term));
            });
        }

        $info = $query->orderBy('materia_id')->orderBy('orden')->orderBy('nombre')->paginate($this->pagination);

        return view('livewire.fases.component', [
            'fases' => $info,
            'materias' => Materia::orderBy('nombre', 'asc')->get(),
        ])->layout('layouts.theme.app');
    }

    public $listeners = ['resetUI', 'Destroy'];

    public function addNew()
    {
        $this->resetUI();
        $this->form = true;
        $this->action = 'Agregar';
    }

    public function CloseModal()
    {
        $this->resetUI();
        $this->dispatchBrowserEvent('close-modal');
    }

    public function resetUI()
    {
        $this->resetValidation();
        $this->resetPage();
        $this->reset('nombre', 'materia_id', 'tipo_accion_id', 'tipo_instancia_id', 'orden', 'institucion_activa', 'selected_id', 'search', 'action', 'componentName', 'form');
        $this->orden = 0;
    }

    public function updatedMateriaId($value)
    {
        $this->tipo_accion_id = null;
    }

    public function updatedForm()
    {
        $this->action = $this->selected_id > 0 ? 'Editar' : 'Agregar';
    }

    public function Edit(Fase $fase)
    {
        $this->selected_id = $fase->id;
        $this->nombre = $fase->nombre;
        $this->materia_id = $fase->materia_id;
        $this->tipo_accion_id = $fase->tipo_accion_id;
        $this->tipo_instancia_id = $fase->tipo_instancia_id;
        $this->orden = $fase->orden ?? 0;
        $this->institucion_activa = $fase->institucion_activa;
        $this->action = 'Editar';
        $this->form = true;
    }

    public function Store()
    {
        try {
            $this->validate(Fase::rules($this->selected_id, $this->materia_id, $this->tipo_accion_id), Fase::$messages);
        } catch (ValidationException $e) {
            $this->dispatchBrowserEvent('noty', [
                'msg' => 'No se guardó la fase. Revise los campos marcados.',
                'type' => 'error',
                'action' => 'error',
            ]);
            throw $e;
        }

        if ($this->selected_id > 0) {
            $faseActual = Fase::find($this->selected_id);
            if ($faseActual && (int) $faseActual->materia_id !== (int) $this->materia_id) {
                $enUsoOtraMateria = Juicio::whereHas('estadoProcesal', fn ($q) => $q->where('fase_id', $faseActual->id))
                    ->whereHas('asunto.procedimiento', fn ($q) => $q->where('materia_id', '!=', $this->materia_id))
                    ->exists();
                if ($enUsoOtraMateria) {
                    $this->dispatchBrowserEvent('noty', ['msg' => 'No puede cambiar la materia: esta fase tiene expedientes asociados a otra materia.', 'type' => 'error', 'action' => '']);
                    return;
                }
            }
        }

        Fase::updateOrCreate(
            ['id' => $this->selected_id],
            [
                'nombre' => $this->nombre,
                'materia_id' => $this->materia_id,
                'tipo_accion_id' => $this->tipo_accion_id ?: null,
                'tipo_instancia_id' => $this->tipo_instancia_id ?: null,
                'orden' => $this->orden ?: 0,
                'institucion_activa' => $this->institucion_activa ?: null,
            ]
        );

        $this->dispatchBrowserEvent('noty', ['msg' => $this->selected_id < 1 ? 'Fase registrada.' : 'Fase actualizada.', 'type' => 'success', 'action' => 'close-modal']);
        $this->resetUI();
    }

    public function Destroy(Fase $fase)
    {
        if (\App\Models\EstadoProcesal::where('fase_id', $fase->id)->exists()) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'No se puede eliminar la fase porque tiene estados procesales asociados.', 'type' => 'error', 'action' => '']);
            return;
        }

        $fase->delete();
        $this->dispatchBrowserEvent('noty', ['msg' => 'Fase eliminada.', 'type' => 'success', 'action' => '']);
    }
}
