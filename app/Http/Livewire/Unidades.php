<?php

namespace App\Http\Livewire;

use App\Models\Canton;
use App\Models\Materia;
use App\Models\Unidad;
use Livewire\Component;
use Livewire\WithPagination;

class Unidades extends Component
{
    use WithPagination;

    public $nombre = '', $canton_id, $canton, $selected_id = 0, $unidad = "";
    public $tipo = 'UNIDAD_JUDICIAL';
    public $activo = true;
    public $materias_seleccionadas = [];
    public $action = 'Listado', $componentName = 'Listado de Dependencias', $search, $form = false;
    private $pagination = 20;
    protected $paginationTheme = 'tailwind';

    public function render()
    {
        $query = Unidad::join('cantones as c', 'c.id', 'dependencias.canton_id')
            ->select('dependencias.*', 'c.nombre as canton')
            ->withCount(['juicios', 'instancias']);

        if (strlen((string) $this->search) > 0) {
            $searchTerm = strtolower(trim($this->search));
            $query->where(function ($q) use ($searchTerm) {
                $q->whereRaw('LOWER(dependencias.nombre) LIKE ?', ["%{$searchTerm}%"])
                ->orWhereRaw('LOWER(c.nombre) LIKE ?', ["%{$searchTerm}%"])
                ->orWhereRaw('LOWER(dependencias.tipo) LIKE ?', ["%{$searchTerm}%"]);
            });
        }

        $info = $query->orderBy('dependencias.tipo')->orderBy('dependencias.nombre')->paginate($this->pagination);

        return view('livewire.unidades.component', [
            'unidades' => $info,
            'cantones' => Canton::orderBy('nombre', 'asc')->get(),
            'materias' => Materia::orderBy('nombre', 'asc')->get(),
            'tipos' => Unidad::TIPOS,
        ])->layout('layouts.theme.app');
    }

    public $listeners = [
        'resetUI',
        'Destroy'
    ];

    public function updatedForm()
    {
        if ($this->selected_id > 0)
            $this->action = 'Editar';
        else
            $this->action = 'Agregar';
    }

    public function noty($msg, $eventName = 'noty', $reset = true, $action = '')
    {
        $this->dispatchBrowserEvent($eventName, ['msg' => $msg, 'type' => 'success', 'action' => $action]);
        if ($reset) $this->resetUI();
    }

    public function addNew()
    {
        $this->resetUI();
        $this->form = true;
        $this->action = 'Agregar';
    }

    public function CloseModal()
    {
        $this->resetUI();
        $this->noty(null, 'close-modal');
    }

    public function resetUI()
    {
        $this->resetValidation();
        $this->resetPage();
        $this->reset('nombre', 'canton_id', 'tipo', 'activo', 'selected_id', 'search', 'action', 'componentName', 'form', 'unidad', 'materias_seleccionadas');
        $this->tipo = 'UNIDAD_JUDICIAL';
        $this->activo = true;
    }

    public function Edit(Unidad $unidad)
    {
        $this->selected_id = $unidad->id;
        $this->nombre = $unidad->nombre;
        $this->canton_id = $unidad->canton_id;
        $this->tipo = $unidad->tipo ?: 'UNIDAD_JUDICIAL';
        $this->activo = (bool) ($unidad->activo ?? true);
        $unidad->loadMissing('materias');
        $this->materias_seleccionadas = $unidad->materias->pluck('id')->toArray();
        $this->action = 'Editar';
        $this->form = true;
    }

    public function Store()
    {
        $this->validate(Unidad::rules($this->selected_id, $this->canton_id), Unidad::$messages);

        $unidad = Unidad::updateOrCreate(
            ['id' => $this->selected_id],
            [
                'nombre' => $this->nombre,
                'tipo' => $this->tipo,
                'nivel' => Unidad::nivelParaTipo($this->tipo),
                'canton_id' => $this->canton_id,
                'activo' => (bool) $this->activo,
            ]
        );

        if ($this->tipo === 'FISCALIA') {
            $unidad->materias()->detach();
        } else {
            $unidad->materias()->sync($this->materias_seleccionadas);
        }

        $this->noty($this->selected_id < 1 ? 'Dependencia registrada' : 'Dependencia actualizada', 'noty', false, 'close-modal');
        $this->resetUI();
    }

    public function Destroy(Unidad $unidad)
    {
        $enJuicios = \App\Models\Juicio::where('unidad_id', $unidad->id)->exists();
        $enInstancias = \App\Models\JuicioInstancia::where('dependencia_id', $unidad->id)->exists();
        $enFuncionarios = $unidad->funcionarios()->exists();

        if ($enJuicios || $enInstancias || $enFuncionarios) {
            $this->noty('No se puede eliminar la dependencia porque está asignada a causas, instancias o funcionarios.', 'noty', false, 'error');
            return;
        }

        $unidad->materias()->detach();
        $unidad->delete();
        $this->noty('Dependencia eliminada');
    }
}
