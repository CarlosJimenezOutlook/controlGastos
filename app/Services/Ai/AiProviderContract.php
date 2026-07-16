<?php

namespace App\Services\Ai;

interface AiProviderContract
{
    /**
     * Send a system + user prompt to the model and return its raw text reply.
     */
    public function complete(string $systemPrompt, string $userPrompt): string;
}
