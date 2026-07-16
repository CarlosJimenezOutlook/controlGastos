<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IngresoPeriodo extends Model
{
    use BelongsToTenant;

    protected $table = 'ingresos_periodo';

    protected $fillable = [
        'tenant_id',
        'periodo_id',
        'ingreso_catalogo_id',
        'monto_ingreso',
    ];

    protected function casts(): array
    {
        return [
            'monto_ingreso' => 'decimal:2',
        ];
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    public function catalogoIngreso(): BelongsTo
    {
        return $this->belongsTo(CatalogoIngreso::class, 'ingreso_catalogo_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(IngresoDetalle::class, 'ingreso_periodo_id');
    }

    public function recalculateTotal(): void
    {
        $this->newQuery()->whereKey($this->id)->lockForUpdate()->first();

        $sum = $this->detalles()->sum('monto');

        $this->updateQuietly([
            'monto_ingreso' => $sum,
        ]);
    }
}
