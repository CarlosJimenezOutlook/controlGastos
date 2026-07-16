<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Movimiento extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'periodo_id',
        'concepto_id',
        'monto_planeado',
        'monto_abonado',
    ];

    protected function casts(): array
    {
        return [
            'monto_planeado' => 'decimal:2',
            'monto_abonado' => 'decimal:2',
            'pendiente' => 'decimal:2',
        ];
    }

    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class);
    }

    public function concepto(): BelongsTo
    {
        return $this->belongsTo(Concepto::class);
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(MovimientoDetalle::class);
    }

    public function recalculateTotals(): void
    {
        $this->newQuery()->whereKey($this->id)->lockForUpdate()->first();

        $sums = $this->detalles()
            ->selectRaw('COALESCE(SUM(monto), 0) as monto, COALESCE(SUM(abonado), 0) as abonado')
            ->first();

        $this->updateQuietly([
            'monto_planeado' => $sums->monto,
            'monto_abonado' => $sums->abonado,
        ]);
    }
}
