<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PagosJuicio extends Model
{
    protected  $table = 'pagos_juicios';

     protected $fillable = [
        'finanzas_juicios_id', 'juicio_instancia_id', 'customer_id', 'user_id', 'monto', 'fecha_pago', 'metodo_pago', 'referencia_transaccion', 'comprobante_ruta', 'estado', 'notas', 'factura_id'
    ];
    use HasFactory;

    public function finanza()
    {
        return $this->belongsTo(FinanzasJuicio::class, 'finanzas_juicios_id');
    }

    Public function User()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function cliente()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function factura()
    {
        return $this->belongsTo(\App\Models\Factura::class, 'factura_id');
    }

    protected static function booted()
    {
        static::creating(function ($pago) {
            if (empty($pago->juicio_instancia_id) && !empty($pago->finanzas_juicios_id)) {
                $juicioId = \App\Models\FinanzasJuicio::whereKey($pago->finanzas_juicios_id)->value('juicio_id');
                if ($juicioId) {
                    $pago->juicio_instancia_id = JuicioInstancia::where('juicio_id', $juicioId)
                        ->where('es_actual', true)->orderByDesc('secuencia')->value('id');
                }
            }
        });

        $tocar = function ($p) {
            $fin = $p->finanza;
            if ($fin) \App\Models\Juicio::recalcularUltimaActividad($fin->juicio_id);
        };
        static::saved($tocar);
        static::deleted($tocar);
    }
}
