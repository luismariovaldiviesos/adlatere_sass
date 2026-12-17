@if($showInstanciaModal)
<div class="fixed inset-0"
     style="position: fixed; inset: 0; z-index: 100000; background-color: rgba(0,0,0,0.65); display: flex; align-items: flex-start; justify-content: center; padding: 1.25rem; overflow-y: auto;"
     wire:click.self="cerrarInstanciaModal">
    <div onclick="event.stopPropagation()"
         class="bg-white rounded-xl shadow-2xl border-2 border-slate-300"
         style="width: min(820px, 96vw); max-height: 90vh; overflow-y: auto; margin: auto; position: relative;">
        <div class="flex justify-between items-center px-6 py-4 sticky top-0 z-10"
             style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);">
            <div>
                <h2 class="text-xl font-bold text-white"><i class="fas fa-layer-group mr-2"></i> Nueva instancia / recurso</h2>
                <p class="text-blue-100 text-sm mt-0.5">La instancia actual se conservará como histórica.</p>
            </div>
            <button type="button" wire:click="cerrarInstanciaModal" class="text-white hover:text-gray-200 text-3xl font-bold leading-none px-2" title="Cerrar">&times;</button>
        </div>

        <div class="p-6 grid grid-cols-12 gap-4">
            <div class="col-span-12 md:col-span-6">
                <label class="form-label font-bold">Tipo de instancia</label>
                <select wire:model="inst_tipo_instancia_id" class="form-select">
                    <option value="">Seleccione...</option>
                    @foreach($inst_tipos_instancia as $tipo)
                        <option value="{{ $tipo->id }}">{{ $tipo->nombre }}</option>
                    @endforeach
                </select>
                @error('inst_tipo_instancia_id') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
            </div>

            <div class="col-span-12 md:col-span-6">
                <label class="form-label font-bold">Tipo de recurso</label>
                <select wire:model.defer="inst_tipo_recurso_id" class="form-select">
                    <option value="">No aplica / sin recurso</option>
                    @foreach($inst_tipos_recurso as $recurso)
                        <option value="{{ $recurso->id }}">{{ $recurso->nombre }}</option>
                    @endforeach
                </select>
                @error('inst_tipo_recurso_id') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
            </div>

            <div class="col-span-12 md:col-span-6">
                <label class="form-label font-bold">Dependencia</label>
                <select wire:model.defer="inst_dependencia_id" class="form-select">
                    <option value="">Seleccione...</option>
                    @foreach($inst_dependencias as $dependencia)
                        <option value="{{ $dependencia->id }}">{{ $dependencia->nombre }} ({{ $dependencia->tipo_label }}{{ $dependencia->canton ? ' · ' . $dependencia->canton->nombre : '' }})</option>
                    @endforeach
                </select>
                @error('inst_dependencia_id') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
            </div>

            <div class="col-span-12 md:col-span-6">
                <label class="form-label font-bold">Estado procesal inicial</label>
                <select wire:model.defer="inst_estado_procesal_id" class="form-select">
                    <option value="">Seleccione...</option>
                    @foreach($inst_estados as $estado)
                        <option value="{{ $estado->id }}">{{ $estado->fase->nombre ?? 'Sin fase' }} · {{ $estado->nombre }}</option>
                    @endforeach
                </select>
                @error('inst_estado_procesal_id') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
            </div>

            <div class="col-span-12 md:col-span-4">
                <label class="form-label font-bold">Fecha de ingreso</label>
                <input type="date" wire:model.defer="inst_fecha_ingreso" class="form-control">
                @error('inst_fecha_ingreso') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
            </div>

            <div class="col-span-12 md:col-span-4">
                <label class="form-label font-bold">Recurrente</label>
                <select wire:model.defer="inst_recurrente" class="form-select">
                    <option value="">No aplica</option>
                    <option value="ACTOR_VICTIMA">Actor / víctima</option>
                    <option value="DEMANDADO_PROCESADO">Demandado / procesado</option>
                    <option value="FISCALIA">Fiscalía</option>
                    <option value="AMBOS">Ambos</option>
                </select>
            </div>

            <div class="col-span-12 md:col-span-4">
                <label class="form-label font-bold">Nº proceso judicial / SATJE</label>
                <input type="text" wire:model.defer="inst_numero_proceso_judicial" class="form-control" placeholder="Se completa al pasar a sede judicial">
                @error('inst_numero_proceso_judicial') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
            </div>

            <div class="col-span-12">
                <label class="form-label font-bold">Observaciones</label>
                <textarea wire:model.defer="inst_observaciones" rows="2" class="form-control" placeholder="Ej: Apelación interpuesta contra la sentencia de primera instancia."></textarea>
                @error('inst_observaciones') <span class="text-red-600 text-xs block mt-1">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="px-6 py-4 border-t bg-slate-50 flex justify-end gap-2 rounded-b-xl">
            <button type="button" wire:click="cerrarInstanciaModal" class="btn btn-outline-secondary px-4">Cancelar</button>
            <button type="button" wire:click="saveInstancia" wire:loading.attr="disabled" wire:target="saveInstancia" class="btn btn-primary px-5">
                <span wire:loading.remove wire:target="saveInstancia"><i class="fas fa-save mr-2"></i> Registrar instancia</span>
                <span wire:loading wire:target="saveInstancia"><i class="fas fa-spinner fa-spin mr-2"></i> Guardando...</span>
            </button>
        </div>
    </div>
</div>
@endif
