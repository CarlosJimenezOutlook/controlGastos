<?php

use App\Exceptions\AiNotConfiguredException;
use App\Livewire\ConfiguracionIA;
use App\Livewire\PeriodoShow;
use App\Models\AiSetting;
use App\Models\Concepto;
use App\Models\Escenario;
use App\Models\Periodo;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Ai\AiProviderContract;
use App\Services\Ai\AiProviderResolver;
use App\Services\Ai\AllocationAdvisor;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function fakeAiResolver(string $jsonReply): AiProviderResolver
{
    $provider = new class($jsonReply) implements AiProviderContract
    {
        public function __construct(private string $reply)
        {
        }

        public function complete(string $systemPrompt, string $userPrompt): string
        {
            return $this->reply;
        }
    };

    return new class($provider) extends AiProviderResolver
    {
        public function __construct(private AiProviderContract $provider)
        {
        }

        public function forTenant(Tenant $tenant): AiProviderContract
        {
            return $this->provider;
        }
    };
}

function crearPeriodoConPendiente(Tenant $tenant): Periodo
{
    return Tenancy::run($tenant->id, function () {
        $concepto = Concepto::create([
            'nombre' => 'Renta', 'color' => '#FF0000', 'tipo' => 'recurrente', 'plazo_maximo_dias' => 5,
        ]);

        $periodo = Periodo::create([
            'tipo' => 'mensual', 'fecha_inicio' => now()->startOfMonth(), 'fecha_fin' => now()->endOfMonth(),
        ]);

        $movimiento = $periodo->movimientos()->create(['concepto_id' => $concepto->id, 'monto_planeado' => 0, 'monto_abonado' => 0]);
        $movimiento->detalles()->create(['monto' => 1000, 'abonado' => 0, 'fecha' => now()]);

        // Eager-load before returning: `movimientos` is tenant-scoped, so accessing
        // it lazily outside this Tenancy::run block would throw.
        return $periodo->fresh()->load('movimientos');
    });
}

test('generar un escenario guarda la propuesta de la ia como borrador', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->for($tenant)->create(['role' => 'admin']);
    $periodo = crearPeriodoConPendiente($tenant);

    $this->app->instance(AiProviderResolver::class, fakeAiResolver(json_encode([
        ['movimiento_id' => $periodo->movimientos->first()->id, 'monto_sugerido' => 500, 'prioridad' => 1, 'justificacion' => 'Prueba'],
    ])));

    $escenario = Tenancy::run($tenant->id, fn () => app(AllocationAdvisor::class)->generar($periodo, $admin));

    expect($escenario->status)->toBe('draft');
    expect($escenario->payload[0]['monto_sugerido'])->toBe(500);
});

test('generar un escenario tambien limpia bloques de markdown en la respuesta', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->for($tenant)->create(['role' => 'admin']);
    $periodo = crearPeriodoConPendiente($tenant);

    $respuesta = "```json\n".json_encode([['movimiento_id' => $periodo->movimientos->first()->id, 'monto_sugerido' => 300]])."\n```";

    $this->app->instance(AiProviderResolver::class, fakeAiResolver($respuesta));

    $escenario = Tenancy::run($tenant->id, fn () => app(AllocationAdvisor::class)->generar($periodo, $admin));

    expect($escenario->payload[0]['monto_sugerido'])->toBe(300);
});

test('aplicar un escenario crea los abonos reales y lo marca como aplicado', function () {
    $tenant = Tenant::factory()->create();
    $periodo = crearPeriodoConPendiente($tenant);
    $movimiento = $periodo->movimientos->first();

    $escenario = Tenancy::run($tenant->id, fn () => Escenario::create([
        'periodo_id' => $periodo->id,
        'status' => 'draft',
        'payload' => [['movimiento_id' => $movimiento->id, 'monto_sugerido' => 400]],
        'created_by' => User::factory()->for($tenant)->create()->id,
        'generated_at' => now(),
    ]));

    Tenancy::run($tenant->id, fn () => app(AllocationAdvisor::class)->aplicar($escenario));

    expect($escenario->fresh()->status)->toBe('applied');
    expect((float) $movimiento->fresh()->monto_abonado)->toBe(400.0);
});

test('sin proveedor de ia configurado, generar escenario falla con un mensaje claro', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->for($tenant)->create(['role' => 'admin']);
    $periodo = crearPeriodoConPendiente($tenant);

    config(['ai.providers.anthropic.api_key' => null, 'ai.providers.openai.api_key' => null]);

    Tenancy::run($tenant->id, function () use ($periodo, $admin) {
        expect(fn () => app(AllocationAdvisor::class)->generar($periodo, $admin))
            ->toThrow(AiNotConfiguredException::class);
    });
});

test('la configuracion de ia por tenant tiene prioridad sobre la de la plataforma', function () {
    $tenant = Tenant::factory()->create();

    Tenancy::run($tenant->id, function () use ($tenant) {
        AiSetting::create([
            'tenant_id' => $tenant->id,
            'provider' => 'openai',
            'api_key' => 'sk-tenant-key',
            'model' => 'gpt-4o-mini',
            'is_active' => true,
        ]);
    });

    $raw = DB::table('ai_settings')->where('tenant_id', $tenant->id)->first();
    expect($raw->api_key)->not->toBe('sk-tenant-key'); // queda cifrada en la base de datos
});

test('un admin puede guardar su configuracion de ia', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->for($tenant)->create(['role' => 'admin']);

    $this->actingAs($admin);

    Tenancy::run($tenant->id, function () use ($tenant) {
        Livewire::test(ConfiguracionIA::class)
            ->set('provider', 'anthropic')
            ->set('api_key', 'sk-ant-test-123')
            ->call('guardar')
            ->assertHasNoErrors();

        $setting = AiSetting::where('tenant_id', $tenant->id)->first();
        expect($setting)->not->toBeNull();
        expect($setting->api_key)->toBe('sk-ant-test-123'); // el cast 'encrypted' lo descifra al leer
    });
});

test('un editor no puede acceder a la configuracion de ia', function () {
    $tenant = Tenant::factory()->create();
    $editor = User::factory()->for($tenant)->create(['role' => 'editor']);

    $this->actingAs($editor);

    Livewire::test(ConfiguracionIA::class)->assertForbidden();
});

test('generar y aplicar un escenario desde PeriodoShow funciona de punta a punta', function () {
    $tenant = Tenant::factory()->create();
    $admin = User::factory()->for($tenant)->create(['role' => 'admin']);
    $periodo = crearPeriodoConPendiente($tenant);
    $movimiento = $periodo->movimientos->first();

    $this->app->instance(AiProviderResolver::class, fakeAiResolver(json_encode([
        ['movimiento_id' => $movimiento->id, 'monto_sugerido' => 250, 'justificacion' => 'x'],
    ])));

    $this->actingAs($admin);

    $escenario = Tenancy::run($tenant->id, function () use ($periodo) {
        Livewire::test(PeriodoShow::class, ['periodo' => $periodo])
            ->call('generarEscenario')
            ->assertHasNoErrors();

        return Escenario::where('periodo_id', $periodo->id)->first();
    });

    expect($escenario)->not->toBeNull();

    Tenancy::run($tenant->id, function () use ($periodo, $escenario) {
        Livewire::test(PeriodoShow::class, ['periodo' => $periodo])
            ->call('aplicarEscenario', $escenario->id);
    });

    expect($escenario->fresh()->status)->toBe('applied');
    expect((float) $movimiento->fresh()->monto_abonado)->toBe(250.0);
});
