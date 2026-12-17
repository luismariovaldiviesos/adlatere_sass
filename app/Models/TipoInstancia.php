<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TipoInstancia extends Model
{
    use HasFactory;

    protected $table = 'tipos_instancia';

    protected $fillable = ['codigo', 'nombre', 'orden', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public static function porCodigo(string $codigo): ?self
    {
        return static::where('codigo', $codigo)->first();
    }

    public function instancias()
    {
        return $this->hasMany(JuicioInstancia::class, 'tipo_instancia_id');
    }

    public function tiposDependenciaPermitidos(): array
    {
        return match ($this->codigo) {
            'PREPROCESAL_FISCAL' => ['FISCALIA'],
            'PRIMERA_INSTANCIA', 'EJECUCION' => ['UNIDAD_JUDICIAL', 'TRIBUNAL_DISTRITAL'],
            'SEGUNDA_INSTANCIA' => ['SALA_PROVINCIAL'],
            'CASACION', 'REVISION' => ['SALA_NACIONAL'],
            'ACCION_EXTRAORDINARIA_CC' => ['CORTE_CONSTITUCIONAL'],
            default => [],
        };
    }

    public function esPreprocesal(): bool
    {
        return $this->codigo === 'PREPROCESAL_FISCAL';
    }

    public function esJudicialPrimera(): bool
    {
        return in_array($this->codigo, ['PRIMERA_INSTANCIA', 'EJECUCION'], true);
    }
}
