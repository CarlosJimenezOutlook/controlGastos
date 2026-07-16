<?php

namespace Database\Seeders;

use App\Models\CatalogoIngreso;
use App\Models\Concepto;
use App\Models\IngresoPeriodo;
use App\Models\Movimiento;
use App\Models\Package;
use App\Models\Periodo;
use App\Models\SuperAdmin;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        SuperAdmin::create([
            'name' => 'Super Admin Demo',
            'email' => 'superadmin@cmpdh.mx',
            'password' => 'password',
        ]);

        $paqueteBasico = Package::create([
            'name' => 'Básico',
            'slug' => 'basico',
            'price_monthly' => 99,
            'max_users' => 3,
            'orden' => 1,
        ]);

        Package::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price_monthly' => 249,
            'max_users' => 10,
            'orden' => 2,
        ]);

        $tenant = Tenant::create([
            'name' => 'Hogar Demo',
            'slug' => 'hogar-demo',
            'status' => 'active',
            'periodo_tipo' => 'mensual',
            'current_package_id' => $paqueteBasico->id,
        ]);

        User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Admin Demo',
            'email' => 'notificaciones@cmpdh.mx',
            'password' => 'password',
            'role' => 'admin',
        ]);

        Tenancy::run($tenant->id, function () use ($tenant) {
            $conceptos = [
                ['nombre' => 'Ahorro', 'color' => '#7030A0', 'tipo' => 'recurrente', 'monto_default' => 3000],
                ['nombre' => 'Comida', 'color' => '#C00000', 'tipo' => 'recurrente', 'monto_default' => 4500],
                ['nombre' => 'Cable', 'color' => '#ED7D31', 'tipo' => 'recurrente', 'monto_default' => 680],
                ['nombre' => 'Tarjeta ML', 'color' => '#2E75B6', 'tipo' => 'recurrente', 'monto_default' => 5300],
                ['nombre' => 'Gas moto', 'color' => '#8B0000', 'tipo' => 'variable', 'monto_default' => 500],
                ['nombre' => 'Colegiatura', 'color' => '#7030A0', 'tipo' => 'recurrente', 'monto_default' => 3464, 'plazo_maximo_dias' => 5],
                ['nombre' => 'Gasolina', 'color' => '#2E75B6', 'tipo' => 'recurrente', 'monto_default' => 1200],
                ['nombre' => 'Abono prestamo', 'color' => '#7030A0', 'tipo' => 'recurrente', 'monto_default' => 2000],
                ['nombre' => 'Papeleria', 'color' => '#375623', 'tipo' => 'variable', 'monto_default' => 200],
                ['nombre' => 'Didi', 'color' => '#00B0F0', 'tipo' => 'variable', 'monto_default' => 350],
            ];

            foreach ($conceptos as $orden => $concepto) {
                Concepto::create($concepto + ['orden' => $orden]);
            }

            $catalogoIngresos = [
                ['nombre' => 'Sueldo', 'color' => '#1F4E78', 'tipo' => 'recurrente', 'monto_default' => 17000],
                ['nombre' => 'Extra', 'color' => '#548235', 'tipo' => 'variable', 'monto_default' => null],
            ];

            foreach ($catalogoIngresos as $orden => $ingreso) {
                CatalogoIngreso::create($ingreso + ['orden' => $orden]);
            }

            $inicio = Carbon::now()->startOfMonth();

            $periodo = Periodo::create([
                'tipo' => 'mensual',
                'fecha_inicio' => $inicio,
                'fecha_fin' => $inicio->copy()->endOfMonth(),
                'generated_at' => now(),
            ]);

            foreach (Concepto::query()->orderBy('orden')->get() as $concepto) {
                $movimiento = Movimiento::create([
                    'periodo_id' => $periodo->id,
                    'concepto_id' => $concepto->id,
                    'monto_planeado' => 0,
                    'monto_abonado' => 0,
                ]);

                $movimiento->detalles()->create([
                    'monto' => $concepto->monto_default ?? 0,
                    'abonado' => 0,
                    'fecha' => $inicio,
                    'nota' => 'Cargo inicial del periodo',
                ]);
            }

            foreach (CatalogoIngreso::query()->where('tipo', 'recurrente')->orderBy('orden')->get() as $ingreso) {
                $ingresoPeriodo = IngresoPeriodo::create([
                    'periodo_id' => $periodo->id,
                    'ingreso_catalogo_id' => $ingreso->id,
                    'monto_ingreso' => 0,
                ]);

                $ingresoPeriodo->detalles()->create([
                    'monto' => $ingreso->monto_default ?? 0,
                    'fecha' => $inicio,
                    'nota' => 'Pago de nomina',
                ]);
            }

            $tenant->update(['next_period_starts_at' => $inicio->copy()->addMonth()]);
        });
    }
}
