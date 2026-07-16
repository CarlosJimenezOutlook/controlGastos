<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatalogoIngreso extends Model
{
    use BelongsToTenant;

    protected $table = 'catalogo_ingresos';

    protected $fillable = [
        'tenant_id',
        'nombre',
        'color',
        'tipo',
        'monto_default',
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

    public function ingresosPeriodo(): HasMany
    {
        return $this->hasMany(IngresoPeriodo::class, 'ingreso_catalogo_id');
    }

    public function esRecurrente(): bool
    {
        return $this->tipo === 'recurrente';
    }
}
