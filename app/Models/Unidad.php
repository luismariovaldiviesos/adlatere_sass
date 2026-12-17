<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Unidad extends Model
{
    use HasFactory;

    protected $table = 'dependencias';

    public const TIPOS = [
        'FISCALIA' => 'Fiscalía',
        'UNIDAD_JUDICIAL' => 'Unidad Judicial',
        'TRIBUNAL_DISTRITAL' => 'Tribunal Distrital',
        'SALA_PROVINCIAL' => 'Sala Provincial',
        'SALA_NACIONAL' => 'Sala Nacional',
        'CORTE_CONSTITUCIONAL' => 'Corte Constitucional',
    ];

    public const NIVELES = [
        'FISCALIA' => 'FISCALIA',
        'UNIDAD_JUDICIAL' => 'PRIMERA',
        'TRIBUNAL_DISTRITAL' => 'PRIMERA',
        'SALA_PROVINCIAL' => 'SEGUNDA',
        'SALA_NACIONAL' => 'CASACION',
        'CORTE_CONSTITUCIONAL' => 'EXTRAORDINARIA',
    ];

    protected $fillable = ['nombre', 'tipo', 'nivel', 'canton_id', 'activo'];

    protected $appends = ['tipo_label'];

    protected $casts = ['activo' => 'boolean'];

    public static function rules($id, $cantonId = null)
    {
        $nombreUnico = Rule::unique('dependencias', 'nombre')
            ->where(fn ($query) => $query->where('canton_id', $cantonId));

        if ($id > 0) {
            $nombreUnico->ignore($id);
        }

        return [
            'nombre' => ['required', $nombreUnico],
            'tipo' => ['required', Rule::in(array_keys(self::TIPOS))],
            'canton_id' => 'required|exists:cantones,id',
        ];
    }

    public static $messages = [
        'nombre.required' => 'Nombre de la dependencia requerido',
        'nombre.unique' => 'Ya existe una dependencia con ese nombre en el cantón seleccionado.',
        'tipo.required' => 'Seleccione el tipo de dependencia.',
        'tipo.in' => 'El tipo de dependencia no es válido.',
        'canton_id.required' => 'Cantón requerido',
    ];

    public static function nivelParaTipo(?string $tipo): string
    {
        return self::NIVELES[$tipo] ?? 'PRIMERA';
    }

    public function getTipoLabelAttribute(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    public function canton()
    {
        return $this->belongsTo(Canton::class);
    }

    public function juicios()
    {
        return $this->hasMany(Juicio::class, 'unidad_id');
    }

    public function instancias()
    {
        return $this->hasMany(JuicioInstancia::class, 'dependencia_id');
    }

    public function funcionarios()
    {
        return $this->belongsToMany(Funcionario::class, 'funcionario_unidad');
    }

    public function materias()
    {
        return $this->belongsToMany(Materia::class, 'materia_unidad')->withTimestamps();
    }

    public function scopeActivas($query)
    {
        return $query->where('activo', true);
    }

    public function scopeFiscalias($query)
    {
        return $query->where('tipo', 'FISCALIA');
    }

    public function scopeJudicialesIniciales($query)
    {
        return $query->whereIn('tipo', ['UNIDAD_JUDICIAL', 'TRIBUNAL_DISTRITAL']);
    }
}
