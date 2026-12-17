<div class="p-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h3 class="text-xl font-bold text-slate-800">Instancias y recursos de la causa</h3>
            <p class="text-sm text-slate-500 mt-1">
                La causa matriz conserva clientes, documentos y facturación. Cada recurso o cambio de grado crea una nueva instancia sin borrar las anteriores.
            </p>
        </div>
        @if($puedeGestionarInstancias ?? false)
        <button type="button" wire:click="abrirInstanciaModal" class="btn btn-primary px-5 py-2.5 whitespace-nowrap">
            <i class="fas fa-plus mr-2"></i> Nueva instancia / recurso
        </button>
        @endif
    </div>

    @php
        $instancias = isset($juicio) && $juicio ? $juicio->instancias : collect();
    @endphp

    @forelse($instancias as $instancia)
    <div class="rounded-xl border p-5 shadow-sm {{ $instancia->es_actual ? 'border-blue-400 bg-blue-50/60' : 'border-slate-200 bg-white' }}">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="badge {{ $instancia->es_actual ? 'badge-primary' : 'badge-secondary' }}">
                        Instancia {{ $instancia->secuencia }}
                    </span>
                    <h4 class="font-bold text-lg text-slate-800">
                        {{ $instancia->tipoInstancia->nombre ?? 'Instancia' }}
                    </h4>
                    @if($instancia->es_actual)
                    <span class="badge badge-success">Actual</span>
                    @endif
                </div>
                <p class="text-sm text-slate-600 mt-1">
                    <i class="fas fa-building mr-1 text-slate-400"></i>
                    {{ $instancia->dependencia->nombre ?? 'Sin dependencia asignada' }}
                    @if($instancia->dependencia && $instancia->dependencia->tipo_label)
                        ({{ $instancia->dependencia->tipo_label }})
                    @endif
                </p>
                @if($instancia->tipoRecurso)
                <p class="text-sm text-slate-600 mt-1">
                    <i class="fas fa-gavel mr-1 text-slate-400"></i>
                    Recurso: {{ $instancia->tipoRecurso->nombre }}
                    @if($instancia->recurrente)
                        · Recurrente: {{ str_replace('_', ' ', $instancia->recurrente) }}
                    @endif
                </p>
                @endif
            </div>
            <div class="text-sm text-slate-600 text-right">
                <div><span class="font-semibold">Ingreso:</span> {{ $instancia->fecha_ingreso?->format('d/m/Y') ?? '—' }}</div>
                <div><span class="font-semibold">Resolución:</span> {{ $instancia->fecha_resolucion?->format('d/m/Y') ?? 'Pendiente' }}</div>
            </div>
        </div>

        <div class="grid grid-cols-12 gap-4 mt-4 text-sm">
            <div class="col-span-12 md:col-span-6">
                <span class="text-slate-500">Estado procesal:</span>
                <span class="font-semibold text-slate-800 ml-1">{{ $instancia->estadoProcesal->nombre ?? 'Sin estado' }}</span>
            </div>
            <div class="col-span-12 md:col-span-6">
                <span class="text-slate-500">Funcionarios:</span>
                @if($instancia->funcionarios->count())
                    <span class="font-semibold text-slate-800 ml-1">
                        {{ $instancia->funcionarios->map(fn($f) => $f->nombre . ' (' . $f->pivot->rol . ($f->pivot->es_ponente ? ', ponente' : '') . ')')->implode('; ') }}
                    </span>
                @else
                    <span class="text-slate-400 ml-1">Sin funcionarios registrados</span>
                @endif
            </div>
            @if($instancia->observaciones)
            <div class="col-span-12">
                <span class="text-slate-500">Observaciones:</span>
                <span class="text-slate-700 ml-1">{{ $instancia->observaciones }}</span>
            </div>
            @endif
        </div>
    </div>
    @empty
    <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-slate-500">
        Esta causa todavía no tiene instancias registradas.
    </div>
    @endforelse</div>
