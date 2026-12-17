<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JuicioInstancia extends Model
{
    use HasFactory;

    protected $table = 'juicio_instancias';

    protected $fillable = [
        'juicio_id',
        'secuencia',
        'tipo_instancia_id',
        'tipo_recurso_id',
        'recurrente',
        'dependencia_id',
        'estado_procesal_id',
        'fecha_ingreso',
        'fecha_resolucion',
        'es_actual',
        'observaciones',
    ];

    protected $casts = [
        'fecha_ingreso' => 'date',
        'fecha_resolucion' => 'date',
        'es_actual' => 'boolean',
    ];

    public function juicio()
    {
        return $this->belongsTo(Juicio::class);
    }

    public function tipoInstancia()
    {
        return $this->belongsTo(TipoInstancia::class, 'tipo_instancia_id');
    }

    public function tipoRecurso()
    {
        return $this->belongsTo(TipoRecurso::class, 'tipo_recurso_id');
    }

    public function dependencia()
    {
        return $this->belongsTo(Unidad::class, 'dependencia_id');
    }

    public function estadoProcesal()
    {
        return $this->belongsTo(EstadoProcesal::class, 'estado_procesal_id');
    }

    public function funcionarios()
    {
        return $this->belongsToMany(Funcionario::class, 'juicio_instancia_funcionario', 'juicio_instancia_id', 'funcionario_id')
            ->withPivot(['rol', 'es_ponente', 'fecha_desde', 'fecha_hasta'])
            ->withTimestamps();
    }

    public function actividades()
    {
        return $this->hasMany(Actividad::class, 'juicio_instancia_id');
    }

    public function audiencias()
    {
        return $this->hasMany(Audiencia::class, 'juicio_instancia_id');
    }

    public function documentos()
    {
        return $this->hasMany(Documento::class, 'juicio_instancia_id');
    }

    public function tareas()
    {
        return $this->hasMany(Tarea::class, 'juicio_instancia_id');
    }

    public function historial()
    {
        return $this->hasMany(JuicioHistorialEstado::class, 'juicio_instancia_id');
    }
}
