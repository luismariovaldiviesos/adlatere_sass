<div class="intro-y col-span-12">
    <div class="intro-y box">
        <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200 dark:border-dark-5">
            <h2 class="font-medium text-base mr-auto">
                {{ $componentName  }} | <span class="font-normal">{{ $action }}</span>
            </h2>
        </div>

        <div class="p-5 ">
            <div class="preview">

                @if ($errors->any())
                    <div class="alert alert-danger mb-4" role="alert">
                        No se guardó la fase. Revise los campos marcados.
                    </div>
                @endif

                <div class="mt-3">
                    <div class="sm:grid grid-cols-2 gap-5">
                        <div>
                            <label  class="form-label">Nombre Fase</label>
                            <input wire:model.defer='nombre' id="nombre" type="text" class="form-control form-control-lg border-start-0 kioskboard" maxlength="250">
                            @error('nombre')
                                <x-alert msg="{{ $message }}" />
                            @enderror
                        </div>

                        <div>
                            <label class="form-label">Materia</label>
                            <select wire:model='materia_id' class="form-select form-select-lg">
                                <option value="">Seleccione...</option>
                                @foreach($materias as $materia)
                                    <option value="{{ $materia->id }}">{{ $materia->nombre }}</option>
                                @endforeach
                            </select>
                            @error('materia_id')
                                <x-alert msg="{{ $message }}" />
                            @enderror
                        </div>

                        <div>
                            <label class="form-label">Tipo de acción (opcional)</label>
                            <select wire:model.defer='tipo_accion_id' class="form-select form-select-lg">
                                <option value="">Todas / no aplica</option>
                                @foreach(($tipos_accion ?? []) as $tipoAccion)
                                    @if(!$materia_id || (int) $tipoAccion->materia_id === (int) $materia_id)
                                    <option value="{{ $tipoAccion->id }}">{{ $tipoAccion->nombre }}</option>
                                    @endif
                                @endforeach
                            </select>
                            @error('tipo_accion_id') <x-alert msg="{{ $message }}" /> @enderror
                        </div>

                        <div>
                            <label class="form-label">Tipo de instancia (opcional)</label>
                            <select wire:model.defer='tipo_instancia_id' class="form-select form-select-lg">
                                <option value="">Cualquiera / no aplica</option>
                                @foreach(($tipos_instancia ?? []) as $tipoInstancia)
                                    <option value="{{ $tipoInstancia->id }}">{{ $tipoInstancia->nombre }}</option>
                                @endforeach
                            </select>
                            @error('tipo_instancia_id') <x-alert msg="{{ $message }}" /> @enderror
                        </div>

                        <div>
                            <label class="form-label">Institución activa</label>
                            <input wire:model.defer='institucion_activa' type="text" class="form-control form-control-lg" placeholder="Ej: Fiscalía, Unidad Judicial Penal...">
                            @error('institucion_activa') <x-alert msg="{{ $message }}" /> @enderror
                        </div>

                        <div>
                            <label class="form-label">Orden</label>
                            <input wire:model.defer='orden' type="number" min="0" class="form-control form-control-lg">
                            @error('orden') <x-alert msg="{{ $message }}" /> @enderror
                        </div>

                        {{-- <div class="grid grid-cols-6">
                            <div class="col-end-2 bg-amber-500">
                                <label class="form-label">Procedimiento</label>
                                <select wire:model.defer='procedimiento_id' class="form-select form-select-lg sm:mr-2">
                                   <option selected="elegir">Elegir</option>
                                   @foreach ($procedimientos as $procedimiento )
                                   <option value="{{ $procedimiento->id }}">{{ $procedimiento->nombre }} - {{ $procedimiento->materia->nombre }}   </option>
                                    @endforeach

                                </select>
                                @error('procedimiento_id')
                                <x-alert msg="{{ $message }}" />
                            @enderror
                            </div>
                        </div> --}}


                    </div>
                </div>



                <div class="mt-5">
                    <x-back />

                    <x-save />
                </div>

            </div>
        </div>

    </div>


    <script>
        // KioskBoard.run('#categoryName', {})
        // const inputCatName = document.getElementById('categoryName')
        // if(inputCatName){
        //     inputCatName.addEventListener('change', ()=> {
        //         @this.name = e.target.value
        //     })
        // }
    </script>

</div>
