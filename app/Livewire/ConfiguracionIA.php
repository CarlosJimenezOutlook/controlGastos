<?php

namespace App\Livewire;

use App\Models\AiSetting;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.app', ['header' => 'Configuración de IA'])]
class ConfiguracionIA extends Component
{
    #[Validate('required|in:anthropic,openai')]
    public string $provider = 'anthropic';

    #[Validate('nullable|string')]
    public ?string $api_key = null;

    #[Validate('nullable|string|max:255')]
    public ?string $model = null;

    public bool $is_active = true;

    public bool $tieneClaveGuardada = false;

    public function mount(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $setting = AiSetting::where('tenant_id', auth()->user()->tenant_id)->first();

        if ($setting) {
            $this->provider = $setting->provider;
            $this->model = $setting->model;
            $this->is_active = $setting->is_active;
            $this->tieneClaveGuardada = true;
        }
    }

    public function render()
    {
        return view('livewire.configuracion-i-a', [
            'plataformaConfigurada' => (bool) config('ai.providers.'.config('ai.default_provider').'.api_key'),
            'proveedorPlataforma' => config('ai.default_provider'),
        ]);
    }

    public function guardar(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $data = $this->validate();

        if (! $this->tieneClaveGuardada && ! $data['api_key']) {
            $this->addError('api_key', 'Ingresa tu API key.');

            return;
        }

        $tenant = auth()->user()->tenant;

        $valores = [
            'provider' => $data['provider'],
            'model' => $data['model'] ?: null,
            'is_active' => $this->is_active,
        ];

        if ($data['api_key']) {
            $valores['api_key'] = $data['api_key'];
        }

        AiSetting::updateOrCreate(['tenant_id' => $tenant->id], $valores);

        $this->api_key = null;
        $this->tieneClaveGuardada = true;
        session()->flash('status', 'Configuración de IA guardada.');
    }

    public function eliminar(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        AiSetting::where('tenant_id', auth()->user()->tenant_id)->delete();

        $this->reset(['api_key', 'model']);
        $this->provider = 'anthropic';
        $this->is_active = true;
        $this->tieneClaveGuardada = false;
    }
}
