<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingresos_periodo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('periodo_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingreso_catalogo_id')->constrained('catalogo_ingresos')->cascadeOnDelete();
            $table->decimal('monto_ingreso', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['periodo_id', 'ingreso_catalogo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingresos_periodo');
    }
};
