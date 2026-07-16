<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoDetalle extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'movimiento_id',
        'monto',
        'abonado',
        'fecha',
        'nota',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'abonado' => 'decimal:2',
            'fecha' => 'date',
        ];
    }

    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(Movimiento::class);
    }
}
