<?php

namespace App\Http\Livewire;

use App\Models\Materia;
use App\Models\TipoAccion;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class TiposAccion extends Component
{
    use WithPagination;

    public $nombre = '', $codigo = '', $materia_id = null, $requiere_fiscalia = false, $orden = 0, $activo = true, $selected_id = 0;
    public $action = 'Listado', $componentName = 'Tipos de Acción Penal', $search = '', $form = false;
    private $pagination = 20;
    protected $paginationTheme = 'tailwind';

    public function render()
    {
        $query = TipoAccion::with('materia')->withCount('procedimientos');

        if (strlen((string) $this->search) > 0) {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('nombre', 'like', $term)
                    ->orWhere('codigo', 'like', $term)
                    ->orWhereHas('materia', fn ($qm) => $qm->where('nombre', 'like', $term));
            });
        }

        return view('livewire.tipos-accion.component', [
            'tipos' => $query->orderBy('materia_id')->orderBy('orden')->orderBy('nombre')->paginate($this->pagination),
            'materias' => Materia::orderBy('nombre')->get(),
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
    }

    public function resetUI()
    {
        $this->resetValidation();
        $this->resetPage();
        $this->reset('nombre', 'codigo', 'materia_id', 'requiere_fiscalia', 'orden', 'activo', 'selected_id', 'search', 'form', 'action');
        $this->componentName = 'Tipos de Acción Penal';
        $this->activo = true;
        $this->requiere_fiscalia = false;
        $this->orden = 0;
    }

    public function Edit(TipoAccion $tipo)
    {
        $this->selected_id = $tipo->id;
        $this->nombre = $tipo->nombre;
        $this->codigo = $tipo->codigo;
        $this->materia_id = $tipo->materia_id;
        $this->requiere_fiscalia = (bool) $tipo->requiere_fiscalia;
        $this->orden = $tipo->orden;
        $this->activo = (bool) $tipo->activo;
        $this->action = 'Editar';
        $this->form = true;
    }

    public function Store()
    {
        $codigo = TipoAccion::normalizarCodigo($this->codigo);
        $this->codigo = $codigo;
        $requiereFiscalia = in_array($codigo, ['PUBLICA', 'PRIVADA', 'CONTRAVENCION'], true)
            ? $codigo === 'PUBLICA'
            : (bool) $this->requiere_fiscalia;

        $this->validate([
            'materia_id' => 'required|exists:materias,id',
            'codigo' => [
                'required', 'string', 'max:40',
                Rule::unique('tipos_accion', 'codigo')->where('materia_id', $this->materia_id)->ignore($this->selected_id),
            ],
            'nombre' => 'required|string|max:120',
            'requiere_fiscalia' => 'boolean',
            'orden' => 'nullable|integer|min:0',
            'activo' => 'boolean',
        ], [
            'codigo.unique' => 'Ya existe un tipo de acción con ese código para esta materia.',
        ]);

        TipoAccion::updateOrCreate(
            ['id' => $this->selected_id],
            [
                'materia_id' => $this->materia_id,
                'codigo' => $codigo,
                'nombre' => $this->nombre,
                'requiere_fiscalia' => $requiereFiscalia,
                'orden' => $this->orden ?: 0,
                'activo' => (bool) $this->activo,
            ]
        );

        $this->dispatchBrowserEvent('noty', ['msg' => $this->selected_id ? 'Tipo de acción actualizado.' : 'Tipo de acción registrado.', 'type' => 'success', 'action' => 'close-modal']);
        $this->resetUI();
    }

    public function Destroy(TipoAccion $tipo)
    {
        if ($tipo->procedimientos()->exists()) {
            $this->dispatchBrowserEvent('noty', ['msg' => 'No se puede eliminar: tiene procedimientos asociados.', 'type' => 'error', 'action' => '']);
            return;
        }

        $tipo->delete();
        $this->dispatchBrowserEvent('noty', ['msg' => 'Tipo de acción eliminado.', 'type' => 'success', 'action' => '']);
    }
}
