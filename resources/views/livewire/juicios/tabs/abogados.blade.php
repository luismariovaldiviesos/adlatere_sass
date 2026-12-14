<div class="p-8 space-y-6">
    @if($puedeGestionarPatrocinador ?? false)
    <div class="grid grid-cols-12 gap-6 items-end">
        <div class="col-span-12 md:col-span-8 relative">
            <label class="form-label text-base font-bold">Buscar Abogado (Usuario)</label>
            <div class="relative">
                <input type="text" 
                       wire:model.debounce.500ms="searchAbogado" 
                       class="form-control h-12 text-lg" 
                       placeholder="Escriba el nombre o correo del abogado...">
                
                @if(strlen($searchAbogado) > 0 && $showAbogadoDropdown)
                    <div class="absolute z-50 w-full bg-white border border-gray-200 rounded-md shadow-lg mt-1 overflow-hidden" style="max-height: 250px; overflow-y: auto;">
                        @forelse($abogados_list as $abg)
                            <div wire:key="abg-{{ $abg->id }}" 
                                 wire:click="selectAbogado({{ $abg->id }}, '{{ addslashes($abg->name) }}')" 
                                 class="p-3 hover:bg-blue-100 cursor-pointer border-b last:border-0 transition-colors duration-200">
                                <span class="font-bold block text-lg">{{ $abg->name }}</span>
                                <small class="text-gray-500 block">{{ $abg->email }} | {{ $abg->especialidad ?? 'Sin especialidad' }}</small>
                            </div>
                        @empty
                            <div class="p-4 text-center bg-gray-50">
                                <p class="text-gray-600">No se encontró el abogado.</p>
                            </div>
                        @endforelse
                    </div>
                @endif
            </div>
        </div>

        <div class="col-span-12 md:col-span-4 flex flex-col sm:flex-row gap-2">
            <select wire:model.defer="abogado_rol_juicio" class="form-select h-12">
                <option value="Abogado Patrocinador">Patrocinador / Representante</option>
                <option value="Abogado Tramitador">Tramitador</option>
            </select>
            <button type="button" class="btn btn-primary text-lg px-4 py-2.5 flex-1 h-12 flex justify-center items-center" wire:click="addAbogado">
                <i class="fas fa-plus mr-2"></i> Asignar
            </button>
            <button type="button" class="btn btn-outline-primary text-lg px-4 py-2.5 h-12 flex justify-center items-center" wire:click="showQuickAbogado">
                <i class="fas fa-user-plus mr-2"></i> Nuevo
            </button>
        </div>
    </div>
    @endif

    <div class="overflow-x-auto mt-6 shadow-sm rounded-lg">
        <table class="table text-base border">
            <thead>
                <tr class="bg-gray-200 text-gray-700">
                    <th class="p-4 font-bold border-b-2">Nombre Completo</th>
                    <th class="p-4 font-bold border-b-2">Rol / Matrícula</th>
                    <th class="p-4 font-bold border-b-2">Correo / Especialidad</th>
                    <th class="p-4 font-bold border-b-2 text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @php
                    // Reutiliza el juicio ya cargado (con filtro de permisos); precarga especialidades una sola vez
                    $abogadosAsignados = (isset($juicio) && $juicio) ? $juicio->abogados : [];
                    if ($abogadosAsignados instanceof \Illuminate\Support\Collection) {
                        $juicio->loadMissing(['abogados.especialidades']);
                        $abogadosAsignados = $juicio->abogados;
                    }
                @endphp

                @forelse($abogadosAsignados as $abg)
                <tr wire:key="abogado-asignado-{{ $abg->id }}" class="hover:bg-gray-100 transition-colors duration-200">
                    <td class="p-4 border-b font-medium">
                        {{ $abg->name }}
                        @if((int) ($juicio->abogado_representante_id ?? 0) === (int) $abg->id)
                            <span class="ml-2 px-2 py-0.5 rounded-full bg-green-100 text-green-700 text-xs font-bold">REPRESENTANTE</span>
                        @endif
                    </td>
                    <td class="p-4 border-b">
                        <small class="block font-medium">{{ $abg->pivot->rol_en_juicio }}</small>
                        <small class="text-gray-500 block">Matrícula: {{ $abg->matricula_profesional ?: 'Sin registrar' }}</small>
                    </td>
                    <td class="p-4 border-b">
                        <small class="block">{{ $abg->email }}</small>
                        <small class="text-gray-500 block">{{ $abg->especialidades->pluck('nombre')->implode(', ') ?? 'N/A' }}</small>
                    </td>
                    <td class="p-4 text-center border-b">
                        @if($puedeGestionarPatrocinador ?? false)
                        <div class="flex justify-center gap-1">
                            @if(str_contains(strtolower($abg->pivot->rol_en_juicio ?? ''), 'patrocinador'))
                            <button type="button" class="btn btn-outline-success btn-sm" wire:click="marcarRepresentante({{ $abg->id }})" title="Designar representante">
                                <i class="fas fa-star"></i>
                            </button>
                            @endif
                            <button type="button" class="btn btn-outline-danger btn-sm" wire:click="removeAbogado({{ $abg->id }})" title="Remover del Juicio">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        @else
                        <span class="text-gray-400 text-sm">Solo lectura</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="p-10 text-center text-gray-500 text-lg">
                        <i class="fas fa-user-tie fa-3x mb-3 text-gray-300 block"></i>
                        Aún no hay abogados asignados a este juicio.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>