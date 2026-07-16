<?php

namespace App\Observers;

use App\Models\MovimientoDetalle;
use Illuminate\Support\Facades\DB;

class MovimientoDetalleObserver
{
    public function saved(MovimientoDetalle $detalle): void
    {
        $this->recalculate($detalle);
    }

    public function deleted(MovimientoDetalle $detalle): void
    {
        $this->recalculate($detalle);
    }

    protected function recalculate(MovimientoDetalle $detalle): void
    {
        DB::transaction(function () use ($detalle) {
            $detalle->movimiento->recalculateTotals();
        });
    }
}
