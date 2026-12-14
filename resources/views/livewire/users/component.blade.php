<div>
@can('ver_usuarios')
    @if (!$form)

        <div class="intro-y col-span-12">

            <div class="intro-y box">

            <h2 class="text-lg font-medium text-center text-them-1 py-4">
                {{ $componentName }}
            </h2>

            {{-- AQUI LLAMAMOS AL COMPONENTE SEARH --}}
            @can('crear_usuarios')
                <x-search />
            @endcan
            {{-- AQUI LLAMAMOS AL COMPONENTE SEARH --}}

            <div class="p-5">
                <div class="preview">
                    <div class="overflow-x-auto">
                        <table class="table">
                            <thead>
                                <tr class="text-theme-1">
                                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap" >NOMBRE</th>
                                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap" >CORREO</th>
                                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap" >MATRÍCULA</th>
                                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap" >ESPECIALIDAD</th>
                                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap" >PERFIL</th>
                                    <th class="border-b-2 dark:border-dark-5 whitespace-nowrap text-center" >ACCIONES</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $user )
                                    <tr class=" dark:bg-dark-1 {{ $loop->index % 2> 0 ? 'bg-gray-200' : '' }}">

                                        <td class="dark:border-dark-5">
                                            <h6 class="mb-1 font-medium">{{ $user->name }}</h6>
                                        </td>
                                        <td class="dark:border-dark-5">
                                            <h6 class="mb-1 font-medium">{{ $user->email }}</h6>
                                        </td>
                                        <td class="dark:border-dark-5">
                                            <h6 class="mb-1 font-medium">{{ $user->matricula_profesional ?: '—' }}</h6>
                                        </td>
                                        <td class="dark:border-dark-5">
                                            <h6 class="mb-1 font-medium">{{ $user->especialidades->pluck('nombre')->implode(', ') ? : 'Sin especialidad' }} </h6>
                                           
                                        </td>
                                        <td class="dark:border-dark-5">
                                            <h6 class="mb-1 font-medium">{{ $user->profile }}</h6>
                                        </td>

                                        <td class="dark:border-dark-5 text-center">
                                            <div class="d-flex justify-content-center">
                                                @if ($user->facturas->count() < 1)
                                                @can('eliminar_usuarios')
                                                    <button type="button" class="btn btn-danger text-white border-0"
                                                    onclick="destroy('users','Destroy', {{ $user->id }})"
                                                    type="button">
                                                        <i class=" fas fa-trash f-2x"></i>
                                                    </button>
                                                @endcan
                                                @endif
                                                @can('editar_usuarios')
                                                <button type="button" class="btn btn-warning text-white border-0 ml-3"
                                                    wire:click.prevent="Edit({{ $user->id }})"
                                                    type="button">
                                                        <i class=" fas fa-edit f-2x"></i>
                                                    </button>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="bg-gray-200 dark:bg-dark-1">
                                        <td colspan="2">
                                            <h6 class="text-center">    NO HAY USUARIOS  </h6>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-spam-12 p-5">
                {{ $users->links() }}
            </div>


            </div>
        </div>
    @else

        @include('livewire.users.form')

    @endif



    {{-- para el buscador  --}}
    <script>

        document.addEventListener('click', (e) => {
            if(e.target.id == 'search'){
                 // KioskBoard.run('#search', {})

                // para no hacer click fuera click dentro
                document.getElementById('search').blur()
                document.getElementById('search').focus()

                const inputSearch = document.getElementById('search')
                inputSearch.addEventListener('change', (e) => {
                 @this.search = e.target.value
                 })

            }
        })


    </script>

@else
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <strong>¡Lo sentimos!</strong> No tienes permisos para ver esta sección.
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endcan


</div>
