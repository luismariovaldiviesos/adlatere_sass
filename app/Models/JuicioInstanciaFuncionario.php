<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JuicioInstanciaFuncionario extends Model
{
    use HasFactory;

    protected $table = 'juicio_instancia_funcionario';

    protected $fillable = [
        'juicio_instancia_id',
        'funcionario_id',
        'rol',
        'es_ponente',
        'fecha_desde',
        'fecha_hasta',
    ];

    protected $casts = [
        'es_ponente' => 'boolean',
        'fecha_desde' => 'date',
        'fecha_hasta' => 'date',
    ];

    public function instancia()
    {
        return $this->belongsTo(JuicioInstancia::class, 'juicio_instancia_id');
    }

    public function funcionario()
    {
        return $this->belongsTo(Funcionario::class);
    }
}
