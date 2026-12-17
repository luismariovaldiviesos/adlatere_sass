<?php

namespace App\Http\Livewire;


use Livewire\Component;
use App\Models\Funcionario;
use Livewire\WithPagination;



class Funcionarios extends Component
{
    use WithPagination;
    


    public $nombre = '', $selected_id = 0, $cargo = '', $telefono = '', $email = '';
    public $action = 'Listado', $componentName = 'Funcionarios', $search, $form = false;
    public $unidades_seleccionadas = []; // Array para guardar múltiples IDs
    private $pagination = 10;
    protected $paginationTheme = 'tailwind';



    public function render()
    {
        if (strlen((string) $this->search) > 0)
            $info = Funcionario::where('nombre', 'like', "%{$this->search}%")->paginate($this->pagination);
        else
            $info = Funcionario::paginate($this->pagination);


        return view('livewire.funcionarios.component',
             ['funcionarios' => $info],
             ['unidades_agrupadas' => \App\Models\Unidad::with('canton')
                                ->orderBy('nombre', 'asc')
                                ->get()
                                ->groupBy(function($unidad) {
                                    return $unidad->canton->nombre ?? 'Sin Ciudad';
                                })]
                )->layout('layouts.theme.app');
    }

    public $listeners = [
        'resetUI',
        'Destroy'
    ];

    public function updatedForm()
    {
        if($this->selected_id > 0)
            $this->action ='Editar';
        else
            $this->action ='Agregar';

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
        // limpiar mensajes rojos de validación
        $this->resetValidation();
        // regresar a la página inicial del componente
        $this->resetPage();
        // regresar propiedades a su valor por defecto
        $this->reset('nombre', 'selected_id', 'search', 'action', 'componentName', 'cargo', 
        'telefono', 'email', 'form','unidades_seleccionadas');
    }

    public function Edit(Funcionario $funcionario)
    {
        $this->selected_id = $funcionario->id;
        $this->nombre = $funcionario->nombre;
        $this->cargo = $funcionario->cargo;
        $this->telefono = $funcionario->telefono;
        $this->email = $funcionario->email;
        $this->unidades_seleccionadas = $funcionario->unidades->pluck('id')->toArray();
        $this->action = 'Editar';
        $this->form = true;

    }

    public function Store()
    {
        $this->validate(Funcionario::rules($this->selected_id), Funcionario::$messages);

        $funcionario = Funcionario::updateOrCreate(
            ['id' => $this->selected_id],
            ['nombre' => $this->nombre, 'cargo' => $this->cargo, 'telefono' => $this->telefono, 'email' => $this->email]
        );
        $funcionario->unidades()->sync($this->unidades_seleccionadas); // Sincronizar las unidades seleccionadas

        
        
        $this->noty($this->selected_id < 1 ? 'Funcionario Registrado' : 'Funcionario Actualizado', 'noty', false, 'close-modal');
        $this->resetUI();
    }


    public function Destroy(Funcionario $funcionario)
    {
        // No se puede eliminar si está asignado a algún juicio (el cascade
        // borraría sus asignaciones silenciosamente). Primero debe quitarse
        // de cada juicio en la pestaña Funcionarios (el historial se conserva).
        $n = \App\Models\Juicio::whereHas('instancias.funcionarios', fn($q) => $q->where('funcionarios.id', $funcionario->id))->count();
        if ($n > 0) {
            $this->noty("No se puede eliminar: está asignado a {$n} instancia(s) de juicios. Quítelo primero de cada instancia.", 'noty', false, 'error');
            return;
        }
        $funcionario->delete();
        $this->noty('Se eliminó el Funcionario');
    }
}
