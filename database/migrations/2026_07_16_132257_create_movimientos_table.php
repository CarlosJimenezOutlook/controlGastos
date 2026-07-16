<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('periodo_id')->constrained()->cascadeOnDelete();
            $table->foreignId('concepto_id')->constrained()->cascadeOnDelete();
            $table->decimal('monto_planeado', 12, 2)->default(0);
            $table->decimal('monto_abonado', 12, 2)->default(0);
            $table->decimal('pendiente', 12, 2)->storedAs('monto_planeado - monto_abonado');
            $table->timestamps();

            $table->unique(['periodo_id', 'concepto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos');
    }
};
