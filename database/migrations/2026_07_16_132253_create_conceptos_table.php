<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conceptos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('nombre');
            $table->string('color', 7);
            $table->enum('tipo', ['recurrente', 'variable'])->default('recurrente');
            $table->decimal('monto_default', 12, 2)->nullable();
            $table->unsignedSmallInteger('plazo_maximo_dias')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('orden')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conceptos');
    }
};
