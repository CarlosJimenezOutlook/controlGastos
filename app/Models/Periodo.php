<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Periodo extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'tipo',
        'fecha_inicio',
        'fecha_fin',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'generated_at' => 'datetime',
        ];
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class);
    }

    public function ingresos(): HasMany
    {
        return $this->hasMany(IngresoPeriodo::class);
    }

    public function escenarios(): HasMany
    {
        return $this->hasMany(Escenario::class);
    }

    public function totalPlaneado(): string
    {
        return (string) $this->movimientos->sum('monto_planeado');
    }

    public function totalAbonado(): string
    {
        return (string) $this->movimientos->sum('monto_abonado');
    }

    public function totalPendiente(): string
    {
        return (string) $this->movimientos->sum('pendiente');
    }

    public function totalIngresos(): string
    {
        return (string) $this->ingresos->sum('monto_ingreso');
    }

    public function totalRecurrente(): string
    {
        return (string) $this->movimientos
            ->filter(fn (Movimiento $m) => $m->concepto->tipo === 'recurrente')
            ->sum('monto_planeado');
    }

    public function totalVariable(): string
    {
        return (string) $this->movimientos
            ->filter(fn (Movimiento $m) => $m->concepto->tipo === 'variable')
            ->sum('monto_planeado');
    }

    public function porcentajeRecurrenteSobreIngresos(): float
    {
        $ingresos = (float) $this->totalIngresos();

        return $ingresos > 0 ? round(((float) $this->totalRecurrente() / $ingresos) * 100, 2) : 0.0;
    }

    public function porcentajeVariableSobreIngresos(): float
    {
        $ingresos = (float) $this->totalIngresos();

        return $ingresos > 0 ? round(((float) $this->totalVariable() / $ingresos) * 100, 2) : 0.0;
    }
}
