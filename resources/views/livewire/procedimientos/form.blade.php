<div class="intro-y col-span-12">
    <div class="intro-y box">
        <div class="flex flex-col sm:flex-row items-center p-5 border-b border-gray-200 dark:border-dark-5">
            <h2 class="font-medium text-base mr-auto">
                {{ $componentName  }} | <span class="font-normal">{{ $action }}</span>
            </h2>
        </div>

        <div class="p-5 ">
            <div class="preview">

                <div class="mt-3">
                    <div class="sm:grid grid-cols-2 gap-5">
                        <div>
                            <label  class="form-label">Nombre Procedimiento</label>
                            <input wire:model.defer='nombre' id="nombre" type="text" class="form-control form-control-lg border-start-0 kioskboard" maxlength="250">
                            @error('nombre')
                                <x-alert msg="{{ $message }}" />
                            @enderror
                        </div>

                        <div>
                            <label class="form-label">Tipo de Acción</label>
                            <select wire:model.defer='tipo_accion_id' class="form-select form-select-lg">
                                <option value="">No aplica / general</option>
                                @foreach(($tipos_accion ?? []) as $tipoAccion)
                                    <option value="{{ $tipoAccion->id }}">
                                        {{ $tipoAccion->nombre }}{{ $tipoAccion->materia ? ' · ' . $tipoAccion->materia->nombre : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('tipo_accion_id')
                                <x-alert msg="{{ $message }}" />
                            @enderror
                        </div>

                        <div class="grid grid-cols-6">
                            <div class="col-end-2 bg-amber-500">
                                <label class="form-label">Materia</label>
                                <select wire:model='materia_id' class="form-select form-select-lg sm:mr-2">
                                   <option value="">Elegir</option>
                                   @foreach ($materias as $materia )
                                   <option value="{{ $materia->id }}">{{ $materia->nombre }}</option>
                                    @endforeach

                                </select>
                                @error('materia_id')
                                <x-alert msg="{{ $message }}" />
                            @enderror
                            </div>
                        </div>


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
