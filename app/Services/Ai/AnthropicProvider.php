<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class AnthropicProvider implements AiProviderContract
{
    public function __construct(
        protected string $apiKey,
        protected string $model = 'claude-haiku-4-5-20251001',
    ) {
    }

    public function complete(string $systemPrompt, string $userPrompt): string
    {
        $response = Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'anthropic-version' => '2023-06-01',
        ])->post('https://api.anthropic.com/v1/messages', [
            'model' => $this->model,
            'max_tokens' => 2048,
            'system' => $systemPrompt,
            'messages' => [
                ['role' => 'user', 'content' => $userPrompt],
            ],
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Anthropic API error: '.$response->body());
        }

        return $response->json('content.0.text') ?? '';
    }
}
