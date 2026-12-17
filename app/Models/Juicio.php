<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Juicio extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['cod_satje', 'numero_expediente_fiscal', 'asunto_id','estado_procesal_id', 'fecha_inicio', 'prioridad', 'unidad_id', 'abogado_representante_id', 'sujetos_fijados_at', 'base_confirmada_at', 'base_confirmada_por', 'created_by'];

    protected $casts = [
        'ultima_actividad_at' => 'datetime',
        'sujetos_fijados_at' => 'datetime',
        'base_confirmada_at' => 'datetime',
    ];

    // Recalcula el último movimiento (lo llaman los observers de
    // Actividad/Audiencia/Documento/Finanzas/Pagos; sin esto no hay semáforo fiable)
    public static function recalcularUltimaActividad($juicioId)
    {
        $j = static::find($juicioId);
        if (!$j) return;
        $ultAct = \App\Models\Actividad::where('juicio_id', $juicioId)->max('fecha_actividad');
        $ultAud = \App\Models\Audiencia::where('juicio_id', $juicioId)->max('fecha_hora');
        $ultDoc = \App\Models\Documento::where('juicio_id', $juicioId)->max('created_at');
        $finId = \App\Models\FinanzasJuicio::where('juicio_id', $juicioId)->value('id');
        $ultPago = $finId ? \App\Models\PagosJuicio::where('finanzas_juicios_id', $finId)->max('fecha_pago') : null;
        $ultFin = \App\Models\FinanzasJuicio::where('juicio_id', $juicioId)->max('updated_at');
        $max = collect([$ultAct, $ultAud, $ultDoc, $ultPago, $ultFin])->filter()->map(fn($f) => \Carbon\Carbon::parse($f))->max();
        $j->ultima_actividad_at = $max ?: $j->fecha_inicio;
        $j->saveQuietly(); // sin disparar eventos (evita loops)
    }

    protected static function booted()
    {
        // Un juicio nuevo nace con el reloj en su fecha de inicio
        static::creating(function ($j) {
            $j->ultima_actividad_at = $j->ultima_actividad_at ?: ($j->fecha_inicio ?? now());
        });
    }

    // Semáforo de alertas: ['color' => green|yellow|red|gray, 'dias', 'hex', 'texto']
    public function getSemaforoAttribute()
    {
        $cfg = \App\Models\PrioridadAlerta::config();
        $base = $this->ultima_actividad_at ?: $this->fecha_inicio;
        $dias = $base ? \Carbon\Carbon::parse($base)->diffInDays(now()) : 0;
        $c = $cfg[$this->prioridad] ?? null;
        if (!$c) {
            return ['color' => 'gray', 'dias' => $dias, 'hex' => '#9ca3af',
                'texto' => $dias . ' días sin movimiento (sin configuración)'];
        }
        if ($dias <= $c->dias_verde) {
            $hex = '#22c55e'; $nivel = 'verde';
        } elseif ($dias <= $c->dias_amarillo) {
            $hex = '#eab308'; $nivel = 'amarillo';
        } else {
            $hex = '#ef4444'; $nivel = 'rojo';
        }
        $texto = $dias . ' días sin movimiento · ' . $this->prioridad . ' en ' . $nivel . ' (rojo a los ' . $c->dias_rojo . ')';
        if (!empty($c->mensaje)) {
            $texto .= ' · ' . $c->mensaje;
        }
        return ['color' => $nivel, 'dias' => $dias, 'hex' => $hex, 'texto' => $texto];
    }

    public static function rules($id, bool $requiereFiscalia = false){
        $ignorar = $id > 0 ? $id : null;

        $codigoUnico = \Illuminate\Validation\Rule::unique('juicios', 'cod_satje');
        $fiscalUnico = \Illuminate\Validation\Rule::unique('juicios', 'numero_expediente_fiscal');
        if ($ignorar) {
            $codigoUnico->ignore($ignorar);
            $fiscalUnico->ignore($ignorar);
        }

        return [
            'cod_satje' => [
                $requiereFiscalia ? 'nullable' : 'required',
                'string',
                'max:255',
                $codigoUnico,
            ],
            'numero_expediente_fiscal' => [
                $requiereFiscalia ? 'required' : 'nullable',
                'string',
                'max:120',
                $fiscalUnico,
            ],
            'asunto_id' => 'required|exists:asuntos,id',
            'estado_procesal_id' => 'required|exists:estados_procesales,id',
            'fecha_inicio' => 'required|date',
            'prioridad' => 'required|in:Baja,Media,Alta,Urgente',
        ];
    }

    public static function messages(){
        return [
            'cod_satje.required' => 'El número de proceso judicial/SATJE es obligatorio para este tipo de causa.',
            'cod_satje.unique' => 'El número de proceso judicial ya existe. Ingrese uno diferente.',
            'numero_expediente_fiscal.required' => 'El número de expediente fiscal (NDD) es obligatorio para acción penal pública.',
            'numero_expediente_fiscal.unique' => 'El número de expediente fiscal ya existe.',
            'asunto_id.required' => 'El asunto es obligatorio.',
            'asunto_id.exists' => 'El asunto seleccionado no es válido.',
            'estado_procesal_id.required' => 'El estado procesal es obligatorio.',
            'estado_procesal_id.exists' => 'El estado procesal seleccionado no es válido.',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_inicio.date' => 'La fecha de inicio debe ser una fecha válida.',
            'prioridad.required' => 'La prioridad es obligatoria.',
            'prioridad.in' => 'La prioridad debe ser una de las siguientes: Baja, Media, Alta, Urgente.'
        ];
    }

    public function instancias(){
        return $this->hasMany(JuicioInstancia::class)->orderBy('secuencia');
    }

    public function instanciaActual(){
        return $this->hasOne(JuicioInstancia::class)->where('es_actual', true)->orderByDesc('secuencia');
    }

    public function instanciaInicial(){
        return $this->hasOne(JuicioInstancia::class)->orderBy('secuencia');
    }

    public function asunto(){
        return $this->belongsTo(Asunto::class);
    }

    public function unidadJudicial(){
        return $this->belongsTo(\App\Models\Unidad::class, 'unidad_id');
    }

    public function estadoProcesal(){
        return $this->belongsTo(EstadoProcesal::class, 'estado_procesal_id');
    }

    //relacion principal con participantes (clientes)
    public function participantes(){
        return $this->belongsToMany(Customer::class, 'juicio_participante')
                    ->withPivot('rol', 'es_cliente') // rol + marca de cliente del despacho
                    ->withTimestamps();
    }

    // Clientes del despacho en este juicio (pueden ser actores, demandados o ambos)
    public function clientes(){
        return $this->participantes()->wherePivot('es_cliente', true);
    }

    public function actores (){
        return $this->participantes()->wherePivot('rol', 'actor');
    }
    public function demandados (){
        return $this->participantes()->wherePivot('rol', 'demandado');
    }

    public function actividades(){
        return $this->hasMany(Actividad::class);
    }

    public function audiencias(){
        return $this->hasMany(Audiencia::class);
    }

    public function historialEstados(){
        return $this->hasMany(JuicioHistorialEstado::class)->orderBy('created_at', 'desc');
    }

    public function documentos(){
        return $this->hasMany(Documento::class);
    }

    public function finanza(){
        return $this->hasOne(FinanzasJuicio::class, 'juicio_id');
    }

    public function pagos(){
        return $this->hasManyThrough(PagosJuicio::class, FinanzasJuicio::class, 'juicio_id', 'finanzas_juicios_id', 'id', 'id');
    }

    // ¿Tiene movimientos? (usa conteos precargados si existen, si no consulta)
    public function getTieneContenidoAttribute()
    {
        $n = ($this->actividades_count ?? $this->actividades()->count())
           + ($this->audiencias_count ?? $this->audiencias()->count())
           + ($this->documentos_count ?? $this->documentos()->count())
           + ($this->pagos_count ?? $this->pagos()->count());
        if ($n > 0) return true;
        $fin = $this->relationLoaded('finanza') ? $this->finanza : $this->finanza()->first();
        return $fin && (($fin->honorarios_totales ?? 0) + ($fin->gastos_extras ?? 0) > 0);
    }

    public function funcionarios (){
        return $this->belongsToMany(\App\Models\Funcionario::class, 'juicio_funcionario')
                    ->withPivot('rol_en_juicio') // para acceder al rol del funcionario en el juicio
                    ->withTimestamps();
    }
    public function creador(){
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function confirmadaPor(){
        return $this->belongsTo(\App\Models\User::class, 'base_confirmada_por');
    }

    public function abogados(){
        return $this->belongsToMany(\App\Models\User::class, 'juicio_user')
                    ->withPivot('rol_en_juicio') // para acceder al rol del funcionario en el juicio
                    ->withTimestamps();
    }

    public function abogadoRepresentante(){
        return $this->belongsTo(\App\Models\User::class, 'abogado_representante_id');
    }
    
}
