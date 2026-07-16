<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periodos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->enum('tipo', ['semanal', 'quincenal', 'mensual']);
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'fecha_inicio']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periodos');
    }
};
