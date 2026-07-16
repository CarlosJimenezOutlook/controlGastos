<?php

namespace App\Support\Tenancy;

use App\Exceptions\TenantContextNotSetException;

class CurrentTenant
{
    protected ?int $id = null;

    public function set(int $id): void
    {
        $this->id = $id;
    }

    public function id(): int
    {
        if ($this->id === null) {
            throw new TenantContextNotSetException(
                'No hay un tenant activo en el contexto actual.'
            );
        }

        return $this->id;
    }

    public function hasContext(): bool
    {
        return $this->id !== null;
    }

    public function clear(): void
    {
        $this->id = null;
    }
}
