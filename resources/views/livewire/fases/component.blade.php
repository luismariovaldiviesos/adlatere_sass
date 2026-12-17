<div>

    @if (!$form)

        <div class="intro-y col-span-12">

            <div class="intro-y box">

            <h2 class="text-lg font-medium text-center text-them-1 py-4">
                {{ $componentName }}
            </h2>

            {{-- AQUI LLAMAMOS AL COMPONENTE SEARH --}}
                <x-search />
            {{-- AQUI LLAMAMOS AL COMPONENTE SEARH --}}

            <div class="p-5">
                <div class="preview">
                    <div class="overflow-x-auto">
                        <table class="table">
                            <thead>
                                <tr class="text-theme-1">
                                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap" >ID</th>
                                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap" >FASE</th>
                                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap" >MATERIA</th>
                                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap" >ACCIÓN / INSTANCIA</th>
                                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap text-center" >ACCIONES</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($fases as $fase) 
                                    <tr class=" dark:bg-dark-1 {{ $loop->index % 2> 0 ? 'bg-gray-200' : '' }}">

                                        <td class="dark:border-dark-5">
                                            <h6 class="mb-1 font-medium">{{ $fase->id }}</h6>

                                        </td>

                                        <td class="dark:border-dark-5">
                                            <h6 class="mb-1 font-medium">{{ $fase->nombre }}</h6>
                                        </td>

                                        <td class="dark:border-dark-5">
                                            @if($fase->materia)
                                                <span class="badge badge-success">{{ $fase->materia->nombre }}</span>
                                            @else
                                                <span class="badge badge-danger">Sin materia</span>
                                            @endif
                                        </td>

                                        <td class="dark:border-dark-5">
                                            <small class="block">{{ $fase->tipoAccion->nombre ?? 'Todas' }}</small>
                                            <small class="block text-gray-500">{{ $fase->tipoInstancia->nombre ?? 'Sin instancia' }}</small>
                                            <small class="block text-gray-400">{{ $fase->institucion_activa }}</small>
                                        </td>

                                        <td class="dark:border-dark-5 text-center">
                                            <div class="d-flex justify-content-center">
                                                @if ($fase->estados_procesales->count() < 1)
                                                    <button type="button" class="btn btn-danger text-white border-0"
                                                    onclick="destroy('fases','Destroy', {{ $fase->id }})"
                                                    type="button">
                                                        <i class=" fas fa-trash f-2x"></i>
                                                    </button>
                                                @endif
                                                <button type="button" class="btn btn-warning text-white border-0 ml-3"
                                                    wire:click.prevent="Edit({{ $fase->id }})"
                                                    type="button">
                                                        <i class=" fas fa-edit f-2x"></i>
                                                    </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="bg-gray-200 dark:bg-dark-1">
                                        <td colspan="5">
                                            <h6 class="text-center">    NO HAY FASES REGISTRADAS </h6>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-spam-12 p-5">
                {{ $fases->links() }}
            </div>


            </div>
        </div>
    @else

        @include('livewire.fases.form')

    @endif



    {{-- para el buscador  --}}
    <script>
         document.addEventListener('click', (e) => {
            if(e.target.id == 'search'){
                KioskBoard.run('#search', {})

                // para no hacer click fuera click dentro
                document.getElementById('search').blur()
                document.getElementById('search').focus()

                const inputSearch = document.getElementById('search')
                inputSearch.addEventListener('change', (e) => {
                 @this.search = e.target.value  // iguala lo que esta en id search con search del comoponente
                 })

            }
        })


    </script>

</div>
