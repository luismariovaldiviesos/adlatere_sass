<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TipoAccion extends Model
{
    use HasFactory;

    protected $table = 'tipos_accion';

    protected $fillable = [
        'materia_id',
        'codigo',
        'nombre',
        'requiere_fiscalia',
        'orden',
        'activo',
    ];

    protected $casts = [
        'requiere_fiscalia' => 'boolean',
        'activo' => 'boolean',
    ];

    public static function rules($id)
    {
        $unique = "unique:tipos_accion,codigo,{$id},id,materia_id,";
        if ($id > 0) {
            $unique = "unique:tipos_accion,codigo,{$id}";
        }

        return [
            'materia_id' => 'nullable|exists:materias,id',
            'codigo' => ['required', 'string', 'max:40'],
            'nombre' => 'required|string|max:120',
            'requiere_fiscalia' => 'boolean',
            'orden' => 'nullable|integer|min:0',
            'activo' => 'boolean',
        ];
    }

    public static function normalizarCodigo(?string $codigo): string
    {
        return strtoupper(\Illuminate\Support\Str::ascii(trim((string) $codigo)));
    }

    public function requiereFiscaliaEfectivo(): bool
    {
        return (bool) $this->requiere_fiscalia
            || static::normalizarCodigo($this->codigo) === 'PUBLICA';
    }

    public function materia()
    {
        return $this->belongsTo(Materia::class);
    }

    public function procedimientos()
    {
        return $this->hasMany(Procedimiento::class, 'tipo_accion_id');
    }

    public function fases()
    {
        return $this->hasMany(Fase::class, 'tipo_accion_id');
    }
}
