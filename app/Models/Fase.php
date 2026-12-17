<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Fase extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'materia_id',
        'tipo_accion_id',
        'tipo_instancia_id',
        'orden',
        'institucion_activa',
    ];

    protected $table = 'fase';

    public static function rules($id, $materiaId = null, $tipoAccionId = null)
    {
        $unique = Rule::unique('fase', 'nombre')
            ->where(fn ($query) => $materiaId ? $query->where('materia_id', $materiaId) : $query);

        if ($id > 0) {
            $unique->ignore($id);
        }

        return [
            'nombre' => ['required', 'min:3', 'max:100', $unique],
            'materia_id' => 'required|exists:materias,id',
            'tipo_accion_id' => [
                'nullable',
                Rule::exists('tipos_accion', 'id')->where('materia_id', $materiaId),
            ],
            'tipo_instancia_id' => 'nullable|exists:tipos_instancia,id',
            'orden' => 'nullable|integer|min:0',
            'institucion_activa' => 'nullable|string|max:120',
        ];
    }

    public static $messages = [
        'nombre.required' => 'Nombre requerido',
        'nombre.min' => 'El nombre debe tener al menos 3 caracteres',
        'nombre.max' => 'El nombre debe tener máximo 100 caracteres',
        'nombre.unique' => 'La fase procesal ya existe para esta materia/acción.',
        'materia_id.required' => 'Seleccione la materia de la fase procesal.',
        'materia_id.exists' => 'La materia seleccionada no es válida.',
        'tipo_accion_id.exists' => 'El tipo de acción no pertenece a la materia seleccionada.',
        'tipo_instancia_id.exists' => 'El tipo de instancia no es válido.',
    ];

    public function materia()
    {
        return $this->belongsTo(Materia::class);
    }

    public function tipoAccion()
    {
        return $this->belongsTo(TipoAccion::class, 'tipo_accion_id');
    }

    public function tipoInstancia()
    {
        return $this->belongsTo(TipoInstancia::class, 'tipo_instancia_id');
    }

    public function estados_procesales()
    {
        return $this->hasMany(EstadoProcesal::class);
    }
}
