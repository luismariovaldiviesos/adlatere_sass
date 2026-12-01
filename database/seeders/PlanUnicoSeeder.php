<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanUnicoSeeder extends Seeder
{
    public function run()
    {
        Plan::updateOrCreate(['name' => 'Instalación Local'], [
            'description' => 'Licencia de por vida. Instalación en servidor propio. Cobro único.',
            'price' => 300.00,
            'invoice_limit' => null,
        ]);

        Plan::updateOrCreate(['name' => 'Servicio en la nube'], [
            'description' => 'Suscripción mensual al servicio en la nube.',
            'price' => 24.99,
            'invoice_limit' => null,
        ]);

        // Plan de prueba sin cargo: usa el flujo simulado, nunca Payphone.
        Plan::updateOrCreate(['name' => 'Prueba Gratuita'], [
            'description' => 'Plan de prueba sin costo. No realiza cargos reales.',
            'price' => 0.00,
            'invoice_limit' => 10,
        ]);

        // Plan de prueba con cobro real mínimo para validar Payphone.
        Plan::updateOrCreate(['name' => 'Prueba de Pago $1'], [
            'description' => 'Plan de prueba con cobro real de $1 para validar Payphone.',
            'price' => 1.00,
            'invoice_limit' => 10,
        ]);
    }
}
