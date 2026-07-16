<?php

namespace App\Services\Ai;

use App\Exceptions\AiNotConfiguredException;
use App\Models\AiSetting;
use App\Models\Tenant;

class AiProviderResolver
{
    public function forTenant(Tenant $tenant): AiProviderContract
    {
        $setting = AiSetting::where('tenant_id', $tenant->id)->where('is_active', true)->first();

        if ($setting) {
            return $this->make($setting->provider, $setting->api_key, $setting->model);
        }

        $provider = config('ai.default_provider');
        $apiKey = config("ai.providers.{$provider}.api_key");

        if (! $apiKey) {
            throw new AiNotConfiguredException(
                'No hay un proveedor de IA configurado. Agrega tu API key en Configuración > IA, o pide al administrador de la plataforma que configure una clave por defecto.'
            );
        }

        return $this->make($provider, $apiKey, config("ai.providers.{$provider}.model"));
    }

    protected function make(string $provider, string $apiKey, ?string $model): AiProviderContract
    {
        return match ($provider) {
            'anthropic' => new AnthropicProvider($apiKey, $model ?? config('ai.providers.anthropic.model')),
            'openai' => new OpenAiProvider($apiKey, $model ?? config('ai.providers.openai.model')),
            default => throw new \InvalidArgumentException("Proveedor de IA no soportado: {$provider}"),
        };
    }
}
