<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Concepto extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'nombre',
        'color',
        'tipo',
        'monto_default',
        'plazo_maximo_dias',
        'is_active',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'monto_default' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class);
    }

    public function esRecurrente(): bool
    {
        return $this->tipo === 'recurrente';
    }
}
