<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Procedimiento extends Model
{
    use HasFactory;

    protected $fillable = ['nombre', 'materia_id', 'tipo_accion_id'];

    public static function rules($id, $materia_id, $tipoAccionId = null)
    {
        $unique = Rule::unique('procedimientos')
            ->where(fn ($query) => $query->where('materia_id', $materia_id))
            ->where(fn ($query) => $tipoAccionId
                ? $query->where('tipo_accion_id', $tipoAccionId)
                : $query->whereNull('tipo_accion_id'));

        if ($id > 0) {
            $unique->ignore($id);
        }

        return [
            'materia_id' => 'required|exists:materias,id',
            'tipo_accion_id' => [
                'nullable',
                Rule::exists('tipos_accion', 'id')->where('materia_id', $materia_id),
            ],
            'nombre' => ['required', 'string', 'max:255', $unique],
        ];
    }

    public static $messages = [
        'nombre.required' => 'Nombre procedimiento requerido',
        'nombre.unique' => 'Procedimiento ya existe en sistema',
        'materia_id.required' => 'Materia requerida',
        'tipo_accion_id.exists' => 'El tipo de acción no pertenece a la materia seleccionada.',
    ];

    public function materia()
    {
        return $this->belongsTo(Materia::class);
    }

    public function tipoAccion()
    {
        return $this->belongsTo(TipoAccion::class, 'tipo_accion_id');
    }

    public function asuntos()
    {
        return $this->hasMany(Asunto::class);
    }
}
