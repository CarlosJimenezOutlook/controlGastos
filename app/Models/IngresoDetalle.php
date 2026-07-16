<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IngresoDetalle extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'ingreso_periodo_id',
        'monto',
        'fecha',
        'nota',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'fecha' => 'date',
        ];
    }

    public function ingresoPeriodo(): BelongsTo
    {
        return $this->belongsTo(IngresoPeriodo::class, 'ingreso_periodo_id');
    }
}
