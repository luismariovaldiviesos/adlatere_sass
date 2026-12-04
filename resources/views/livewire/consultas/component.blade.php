<div>

    @if($puedeEntrar)

    @if (!$form)

        <div class="intro-y col-span-12">

            <div class="intro-y box">

            <h2 class="text-lg font-medium text-center text-them-1 py-4">
                @if($esPanelAbogado) Mis consultas asignadas @else {{ $componentName }} @endif
            </h2>

                @if($esPanelAbogado)
                <div class="intro-y col-span-12 flex flex-wrap sm:flex-nowrap items-center mt-2 p-4">
                    <div class="w-full sm:w-auto mt-3 sm:mt-0 sm:ml-auto md:ml:0">
                        <div class="relative text-gray-700 dark:text-gray-300">
                            <input wire:model="search" type="text" class="form-control box placeholder-theme-13 w-full sm:w-auto" placeholder="Buscar...">
                            <i class="w-4 h-4 absolute my-auto inset-y-0 mr-3 rigth-0 fas fa-search"></i>
                        </div>
                    </div>
                </div>
                @else
                    @can('crear_consulta')
                    <x-search />
                    @else
                    <div class="intro-y col-span-12 flex flex-wrap sm:flex-nowrap items-center mt-2 p-4">
                        <div class="w-full sm:w-auto mt-3 sm:mt-0 sm:ml-auto md:ml:0">
                            <div class="relative text-gray-700 dark:text-gray-300">
                                <input wire:model="search" type="text" class="form-control box placeholder-theme-13 w-full sm:w-auto" placeholder="Buscar...">
                                <i class="w-4 h-4 absolute my-auto inset-y-0 mr-3 rigth-0 fas fa-search"></i>
                            </div>
                        </div>
                    </div>
                    @endcan
                @endif

                {{-- FILTROS DEL PANEL --}}
                <div class="px-5 pb-2 flex flex-wrap gap-3 items-end">
                    <div>
                        <label class="form-label text-xs">Atención</label>
                        <select wire:model="filtroAtencion" class="form-select w-auto">
                            <option value="todos">Todas</option>
                            <option value="pendiente">Pendientes</option>
                            <option value="atendida">Atendidas</option>
                            <option value="convertida">Convertidas en juicio</option>
                        </select>
                    </div>
                    @if($puedeAdministrar)
                    <div>
                        <label class="form-label text-xs">Facturación</label>
                        <select wire:model="filtroPago" class="form-select w-auto">
                            <option value="todos">Todas</option>
                            <option value="pendiente">Pendientes de pago</option>
                            <option value="pagada">Pagadas</option>
                            <option value="en_facturacion">En facturación</option>
                            <option value="facturada">Facturadas</option>
                            <option value="no_factura">No se cobra</option>
                        </select>
                    </div>
                    @endif
                    @if($esAbogado)
                    <div class="flex items-center gap-2 pb-2">
                        <input type="checkbox" wire:model="soloMias" id="soloMias" class="form-check-input">
                        <label for="soloMias" class="text-xs">Solo mis asignadas</label>
                    </div>
                    @endif
                </div>

            <div class="p-5">
                <div class="preview">
                    <div class="overflow-x-auto">
                        <table class="table">
                            <thead>
                                <tr class="text-theme-1">
                                    <th class="border-b-2 whitespace-nowrap">CLIENTE</th>
                                    <th class="border-b-2 whitespace-nowrap">ASUNTO</th>
                                    <th class="border-b-2 whitespace-nowrap">@if($esPanelAbogado) NOTAS @else ABOGADO @endif</th>
                                    @if($puedeAdministrar)<th class="border-b-2 whitespace-nowrap">COSTO</th>@endif
                                    <th class="border-b-2 whitespace-nowrap">ATENCIÓN</th>
                                    @if($puedeAdministrar)<th class="border-b-2 whitespace-nowrap">PAGO</th>@endif
                                    <th class="border-b-2 whitespace-nowrap text-center">ACCIONES</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($consultas as $con)
                                    <tr class="{{ $loop->index % 2 > 0 ? 'bg-gray-200' : '' }}">
                                        <td>
                                            <h6 class="mb-1 font-medium">{{ $con->customer->businame ?? '—' }}</h6>
                                            <small class="text-gray-500">{{ $con->customer->valueidenti ?? '' }}</small>
                                        </td>
                                        <td>
                                            <h6 class="mb-1 font-medium">{{ $con->asunto->nombre ?? '—' }}</h6>
                                            <small class="text-gray-500">{{ $con->asunto->procedimiento->materia->nombre ?? '' }}</small>
                                        </td>
                                        <td>
                                            @if($esPanelAbogado)
                                                @php $txtNotas = trim(strip_tags($con->notas ?? '')); @endphp
                                                @if($txtNotas !== '')
                                                    <span title="{{ $txtNotas }}" class="text-sm text-gray-700">
                                                        {{ \Illuminate\Support\Str::limit($txtNotas, 80) }}
                                                    </span>
                                                @else
                                                    <span class="text-xs text-gray-400 italic">Sin notas</span>
                                                @endif
                                            @else
                                                <h6 class="mb-1 font-medium">{{ $con->abogado->name ?? 'Sin asignar' }}</h6>
                                            @endif
                                        </td>
                                        @if($puedeAdministrar)
                                        <td>
                                            <h6 class="mb-1 font-medium">${{ number_format($con->costo, 2) }}</h6>
                                        </td>
                                        @endif
                                        <td>
                                            @if($con->estado_atencion === 'pendiente')
                                                <span class="badge bg-warning text-blue">Pendiente</span>
                                            @elseif($con->estado_atencion === 'atendida')
                                                <span class="badge bg-primary text-blue">Atendida</span>
                                            @else
                                                <span class="badge bg-success text-blue">Juicio #{{ $con->juicio_id }}</span>
                                            @endif
                                        </td>
                                        @if($puedeAdministrar)
                                        <td>
                                            @if($con->estado_pago === 'facturada')
                                                <span class="badge bg-success text-blue">Facturada</span>
                                            @elseif($con->estado_pago === 'en_facturacion')
                                                <span class="badge bg-info text-blue">En facturación</span>
                                            @elseif($con->estado_pago === 'pagada')
                                                <span class="badge bg-primary text-blue">Pagada</span>
                                            @elseif($con->estado_pago === 'no_factura')
                                                <span class="badge bg-secondary text-blue">No se cobra</span>
                                            @else
                                                <span class="badge bg-warning text-blue">Pendiente</span>
                                            @endif
                                            @if($con->comprobante_ruta)
                                            <div class="mt-1">
                                                <button type="button" class="btn btn-outline-primary btn-sm"
                                                    wire:click.prevent="descargarComprobante({{ $con->id }})" title="Descargar comprobante">
                                                    <i class="fas fa-download"></i> Comprobante
                                                </button>
                                            </div>
                                            @endif
                                            @if($con->pago_registrado_por)
                                            <div class="text-xs text-gray-500 mt-1">
                                                Pago por {{ $con->pagoRegistradoPor->name ?? 'usuario' }}
                                                @if($con->pago_registrado_en)
                                                    · {{ $con->pago_registrado_en->format('d/m/Y H:i') }}
                                                @endif
                                            </div>
                                            @endif
                                        </td>
                                        @endif
                                        <td class="text-center">
                                            <div class="flex justify-center gap-1 flex-wrap">
                                                @php
                                                $verSoloDetalle = $con->estaBloqueada();
                                                @endphp
                                                @if(auth()->user()->can('editar_datos_consulta') || auth()->user()->can('guardar_notas_consulta'))
                                                <button type="button" class="btn {{ $verSoloDetalle ? 'btn-secondary' : 'btn-warning text-blue' }} border-0"
                                                    wire:click.prevent="Edit({{ $con->id }})"
                                                    title="{{ $verSoloDetalle ? 'Ver detalle' : 'Editar / Atender' }}">
                                                    <i class="fas {{ $verSoloDetalle ? 'fa-eye' : 'fa-edit' }}"></i>
                                                </button>
                                                @endif
                                                @can('atender_consulta')
                                                @if($con->estado_atencion === 'pendiente'
                                                    && (int) $con->abogado_id === (int) auth()->id()
                                                    && $esAbogado)
                                                @if($con->tiene_notas)
                                                <button type="button" class="btn btn-primary text-blue border-0"
                                                    wire:click.prevent="atender({{ $con->id }})" title="Marcar atendida">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                @else
                                                <button type="button" class="btn btn-secondary text-blue border-0" disabled
                                                    title="Escriba notas antes de marcar la consulta como atendida">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                @endif
                                                @endif
                                                @endcan
                                                @can('facturar_consulta')
                                                @if($puedeFacturarConsulta && $con->estado_pago === 'pagada' && !$con->factura_id)
                                                <button type="button" class="btn btn-info text-blue border-0"
                                                    wire:click.prevent="irAFacturar({{ $con->id }})" title="Facturar en carrito (puede cambiar de cliente)">
                                                    <i class="fas fa-file-invoice-dollar"></i>
                                                </button>
                                                @endif
                                                @if($puedeFacturarConsulta && $con->estado_pago === 'en_facturacion' && $con->factura_id)
                                                <button type="button" class="btn btn-success text-white border-0"
                                                    wire:click.prevent="emitirFacturaConsulta({{ $con->id }})" title="Emitir borrador al SRI">
                                                    <i class="fas fa-paper-plane"></i>
                                                </button>
                                                @endif
                                                @endcan
                                                @can('marcar_pagada_consulta')
                                                @if($puedeRegistrarPago && $con->estado_pago === 'pendiente')
                                                <button type="button" class="btn btn-outline-success border-0"
                                                    wire:click.prevent="abrirPago({{ $con->id }})" title="Registrar pago">
                                                    <i class="fas fa-dollar-sign"></i>
                                                </button>
                                                <button type="button" class="btn btn-outline-secondary border-0"
                                                    wire:click.prevent="marcarNoFactura({{ $con->id }})" title="No se cobra">
                                                    <i class="fas fa-ban"></i>
                                                </button>
                                                @endif
                                                @endcan
                                                @can('convertir_consulta')
                                                @if($esAdmin && $con->estado_atencion === 'atendida')
                                                <button type="button" class="btn btn-success text-blue border-0"
                                                    wire:click.prevent="convertirAJuicio({{ $con->id }})" title="Convertir en juicio">
                                                    <i class="fas fa-gavel"></i>
                                                </button>
                                                @endif
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="bg-gray-200">
                                        <td colspan="7"><h6 class="text-center">NO HAY CONSULTAS</h6></td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            @if($puedeAdministrar)
            <div class="px-5 pb-4 grid grid-cols-12 gap-4">
                <div class="col-span-12 sm:col-span-6">
                    <div class="box p-4 text-center border-l-4 border-green-500">
                        <div class="text-xs text-gray-500 uppercase">Facturadas</div>
                        <div class="text-2xl font-bold">{{ $totales['facturadas_n'] }}</div>
                        <div class="text-lg font-semibold text-green-600">${{ number_format($totales['facturadas_valor'], 2) }}</div>
                    </div>
                </div>
                <div class="col-span-12 sm:col-span-6">
                    <div class="box p-4 text-center border-l-4 border-yellow-500">
                        <div class="text-xs text-gray-500 uppercase">No facturadas</div>
                        <div class="text-2xl font-bold">{{ $totales['nofacturadas_n'] }}</div>
                        <div class="text-lg font-semibold text-yellow-600">${{ number_format($totales['nofacturadas_valor'], 2) }}</div>
                    </div>
                </div>
            </div>
            @endif

            <div class="col-spam-12 p-5">
                {{ $consultas->links() }}
            </div>

            </div>
        </div>
    @else

        @include('livewire.consultas.form')

    @endif

    @if($pagoModalOpen)
    <div class="fixed inset-0 flex items-center justify-center px-4" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 120; display: flex; align-items: center; justify-content: center; padding: 1rem; overflow-y: auto; background-color: rgba(0,0,0,.6);" wire:click.self="cerrarPago">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-lg overflow-hidden" style="max-height: 90vh; overflow-y: auto; margin: auto;">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200">
                <div>
                    <h3 class="text-lg font-bold text-gray-800">Registrar pago de consulta</h3>
                    <p class="text-sm text-gray-500">
                        {{ $pagoConsultaInfo->customer->businame ?? 'Cliente' }}
                        · Consulta #{{ $pagoConsultaInfo->id ?? '' }}
                    </p>
                </div>
                <button type="button" class="text-gray-500 hover:text-red-600 text-2xl leading-none" wire:click="cerrarPago">&times;</button>
            </div>

            <div class="p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Método de pago *</label>
                        <select wire:model.defer="pagoMetodo" class="form-select">
                            <option value="Efectivo">Efectivo</option>
                            <option value="Transferencia">Transferencia</option>
                            <option value="Tarjeta">Tarjeta</option>
                            <option value="Otro">Otro</option>
                        </select>
                        @error('pagoMetodo') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="form-label">Fecha de pago *</label>
                        <input type="date" wire:model.defer="pagoFecha" class="form-control">
                        @error('pagoFecha') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div>
                    <label class="form-label">Comprobante</label>
                    <input type="file" wire:model="pagoComprobante" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                    <p class="text-xs text-gray-500 mt-1">Obligatorio para transferencia, tarjeta u otro. Máximo 5 MB.</p>
                    <div wire:loading wire:target="pagoComprobante" class="text-primary text-xs mt-1">Subiendo archivo...</div>
                    @error('pagoComprobante') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror

                    @if($pagoComprobanteActual)
                    <a href="{{ route('tenant.media', ['path' => $pagoComprobanteActual]) }}" target="_blank" class="inline-flex items-center text-sm text-blue-700 mt-2">
                        <i class="fas fa-paperclip mr-1"></i> Ver comprobante actual
                    </a>
                    @endif
                </div>

                <div class="bg-gray-50 border rounded p-3 text-sm text-gray-600">
                    <div>Importe: <strong>${{ number_format($pagoConsultaInfo->costo ?? 0, 2) }}</strong></div>
                    <div>Abogado: {{ $pagoConsultaInfo->abogado->name ?? 'Sin asignar' }}</div>
                </div>
            </div>

            <div class="flex justify-end gap-2 px-5 py-4 border-t border-gray-200 bg-gray-50">
                <button type="button" class="btn btn-outline-secondary" wire:click="cerrarPago">Cancelar</button>
                <button type="button" class="btn btn-primary" wire:click="guardarPago" wire:loading.attr="disabled" wire:target="guardarPago,pagoComprobante">
                    <span wire:loading.remove wire:target="guardarPago"><i class="fas fa-save mr-1"></i> Guardar pago</span>
                    <span wire:loading wire:target="guardarPago">Guardando...</span>
                </button>
            </div>
        </div>
    </div>
    @endif

    @else
    <div class="alert alert-danger" role="alert">
        <strong>¡Lo sentimos!</strong> No tienes permisos para ver esta sección.
    </div>
    @endif

</div>
