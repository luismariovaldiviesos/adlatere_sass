<div>
    @if(!$form)
    <div class="intro-y col-span-12">
        <div class="intro-y box">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-5 py-4 border-b">
                <h2 class="text-lg font-medium text-them-1">{{ $componentName }}</h2>
                <button type="button" wire:click="addNew" class="btn btn-primary shadow-md">
                    <i class="fas fa-plus mr-2"></i> Nuevo tipo de acción
                </button>
            </div>
            <div class="p-5">
                <div class="mb-4">
                    <input type="text" wire:model.defer="search" class="form-control" placeholder="Buscar por nombre, código o materia...">
                </div>
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr class="text-theme-1">
                                <th>MATERIA</th>
                                <th>CÓDIGO</th>
                                <th>NOMBRE</th>
                                <th>INICIA EN FISCALÍA</th>
                                <th>ORDEN</th>
                                <th>PROCEDIMIENTOS</th>
                                <th class="text-center">ACCIONES</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tipos as $tipo)
                            <tr>
                                <td class="font-medium">{{ $tipo->materia->nombre ?? 'Sin materia' }}</td>
                                <td>{{ $tipo->codigo }}</td>
                                <td>{{ $tipo->nombre }}</td>
                                <td>
                                    <span class="badge {{ $tipo->requiere_fiscalia ? 'badge-success' : 'badge-secondary' }}">
                                        {{ $tipo->requiere_fiscalia ? 'Sí' : 'No' }}
                                    </span>
                                </td>
                                <td>{{ $tipo->orden }}</td>
                                <td>{{ $tipo->procedimientos_count }}</td>
                                <td class="text-center">
                                    <button type="button" wire:click="Edit({{ $tipo->id }})" class="btn btn-warning text-white btn-sm mr-1"><i class="fas fa-edit"></i></button>
                                    <button type="button" wire:click="Destroy({{ $tipo->id }})" onclick="confirm('¿Eliminar este tipo de acción?') || event.stopImmediatePropagation()" class="btn btn-danger text-white btn-sm"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center py-8 text-gray-500">No hay tipos de acción registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $tipos->links() }}</div>
            </div>
        </div>
    </div>
    @else
    <div class="intro-y col-span-12">
        <div class="intro-y box">
            <div class="flex items-center justify-between p-5 border-b">
                <h2 class="font-medium text-base">{{ $componentName }} | <span class="font-normal">{{ $action }}</span></h2>
                <button type="button" wire:click="CloseModal" class="btn btn-outline-secondary btn-sm">Volver</button>
            </div>
            <div class="p-5 grid grid-cols-12 gap-4">
                <div class="col-span-12 md:col-span-6">
                    <label class="form-label">Materia</label>
                    <select wire:model.defer="materia_id" class="form-select">
                        <option value="">Seleccione...</option>
                        @foreach($materias as $materia)
                            <option value="{{ $materia->id }}">{{ $materia->nombre }}</option>
                        @endforeach
                    </select>
                    @error('materia_id') <x-alert msg="{{ $message }}" /> @enderror
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label class="form-label">Código</label>
                    <input type="text" wire:model.defer="codigo" class="form-control" placeholder="Ej: PUBLICA, PRIVADA, CONTRAVENCION">
                    @error('codigo') <x-alert msg="{{ $message }}" /> @enderror
                </div>
                <div class="col-span-12">
                    <label class="form-label">Nombre</label>
                    <input type="text" wire:model.defer="nombre" class="form-control" placeholder="Ej: Acción Penal Pública">
                    @error('nombre') <x-alert msg="{{ $message }}" /> @enderror
                </div>
                <div class="col-span-12 md:col-span-4">
                    <label class="form-label">Orden</label>
                    <input type="number" wire:model.defer="orden" class="form-control" min="0">
                </div>
                <div class="col-span-12 md:col-span-4">
                    <label class="form-label">¿Inicia en Fiscalía?</label>
                    <select wire:model.defer="requiere_fiscalia" class="form-select">
                        <option value="1">Sí, requiere Fiscalía</option>
                        <option value="0">No, inicia en sede judicial</option>
                    </select>
                </div>
                <div class="col-span-12 md:col-span-4">
                    <label class="form-label">Estado</label>
                    <select wire:model.defer="activo" class="form-select">
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>
                <div class="col-span-12 flex justify-end mt-4">
                    <button type="button" wire:click="Store" class="btn btn-primary px-6"><i class="fas fa-save mr-2"></i> Guardar</button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
