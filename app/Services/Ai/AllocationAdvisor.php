<?php

namespace App\Services\Ai;

use App\Models\Escenario;
use App\Models\Movimiento;
use App\Models\Periodo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AllocationAdvisor
{
    public function __construct(protected AiProviderResolver $resolver)
    {
    }

    /**
     * Ask the tenant's configured AI provider how to allocate the available
     * income across this period's outstanding balances without missing any
     * concepto's payment deadline, and save the proposal as a draft escenario.
     */
    public function generar(Periodo $periodo, User $usuario): Escenario
    {
        $tenant = $usuario->tenant;
        $provider = $this->resolver->forTenant($tenant);

        $periodo->loadMissing(['movimientos.concepto', 'ingresos']);

        $pendientes = $periodo->movimientos
            ->filter(fn (Movimiento $m) => (float) $m->pendiente > 0)
            ->map(function (Movimiento $m) use ($periodo) {
                $fechaLimite = $m->concepto->plazo_maximo_dias
                    ? $periodo->fecha_inicio->copy()->addDays($m->concepto->plazo_maximo_dias)->toDateString()
                    : null;

                return [
                    'movimiento_id' => $m->id,
                    'concepto' => $m->concepto->nombre,
                    'tipo' => $m->concepto->tipo,
                    'pendiente' => (float) $m->pendiente,
                    'fecha_limite_pago' => $fechaLimite,
                ];
            })
            ->values()
            ->all();

        $ingresoDisponible = (float) $periodo->totalIngresos() - (float) $periodo->totalAbonado();

        $userPrompt = json_encode([
            'periodo' => [
                'fecha_inicio' => $periodo->fecha_inicio->toDateString(),
                'fecha_fin' => $periodo->fecha_fin->toDateString(),
            ],
            'ingreso_disponible' => $ingresoDisponible,
            'pagos_pendientes' => $pendientes,
        ], JSON_UNESCAPED_UNICODE);

        $respuesta = $provider->complete($this->systemPrompt(), $userPrompt);

        return Escenario::create([
            'periodo_id' => $periodo->id,
            'status' => 'draft',
            'prompt' => $userPrompt,
            'payload' => $this->parsear($respuesta),
            'created_by' => $usuario->id,
            'generated_at' => now(),
        ]);
    }

    /**
     * Convert a draft escenario's suggested amounts into real abonos
     * (movimiento_detalles), respecting the human-in-the-loop approval step.
     */
    public function aplicar(Escenario $escenario): void
    {
        DB::transaction(function () use ($escenario) {
            foreach ($escenario->payload as $item) {
                $monto = (float) ($item['monto_sugerido'] ?? 0);
                $movimientoId = $item['movimiento_id'] ?? null;

                if ($monto <= 0 || ! $movimientoId) {
                    continue;
                }

                $movimiento = Movimiento::find($movimientoId);

                if (! $movimiento || $movimiento->periodo_id !== $escenario->periodo_id) {
                    continue;
                }

                $movimiento->detalles()->create([
                    'monto' => 0,
                    'abonado' => $monto,
                    'fecha' => now(),
                    'nota' => "Aplicado desde sugerencia de IA (escenario #{$escenario->id})",
                ]);
            }

            $escenario->update(['status' => 'applied', 'applied_at' => now()]);
        });
    }

    protected function systemPrompt(): string
    {
        return <<<'PROMPT'
        Eres un asistente financiero para un sistema de control de gastos personales.
        Se te da un ingreso disponible y una lista de pagos pendientes (pagos_pendientes),
        cada uno con su monto pendiente y, si aplica, una fecha límite de pago.
        Propone cuánto abonar a cada pago en este periodo para no incumplir ningún plazo,
        priorizando los que vencen antes y los que no tienen fecha límite al final.
        La suma de los montos sugeridos no debe exceder el ingreso disponible.
        Responde ÚNICAMENTE con un arreglo JSON válido, sin texto adicional ni bloques de código,
        con esta forma exacta:
        [{"movimiento_id": number, "monto_sugerido": number, "prioridad": number, "justificacion": string}]
        PROMPT;
    }

    protected function parsear(string $respuesta): array
    {
        $limpio = trim($respuesta);
        $limpio = preg_replace('/^```(?:json)?/', '', $limpio);
        $limpio = preg_replace('/```$/', '', $limpio);

        $data = json_decode(trim($limpio), true);

        if (! is_array($data)) {
            throw new RuntimeException('La IA no devolvió una respuesta con el formato esperado.');
        }

        return $data;
    }
}
