<?php

namespace App\Observers;

use App\Models\IngresoDetalle;
use Illuminate\Support\Facades\DB;

class IngresoDetalleObserver
{
    public function saved(IngresoDetalle $detalle): void
    {
        $this->recalculate($detalle);
    }

    public function deleted(IngresoDetalle $detalle): void
    {
        $this->recalculate($detalle);
    }

    protected function recalculate(IngresoDetalle $detalle): void
    {
        DB::transaction(function () use ($detalle) {
            $detalle->ingresoPeriodo->recalculateTotal();
        });
    }
}
