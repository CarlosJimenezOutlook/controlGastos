<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Cashier\Billable;

class Tenant extends Model
{
    use Billable, HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'status',
        'periodo_tipo',
        'next_period_starts_at',
        'current_package_id',
    ];

    protected function casts(): array
    {
        return [
            'next_period_starts_at' => 'date',
            'trial_ends_at' => 'datetime',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function conceptos(): HasMany
    {
        return $this->hasMany(Concepto::class);
    }

    public function catalogoIngresos(): HasMany
    {
        return $this->hasMany(CatalogoIngreso::class);
    }

    public function periodos(): HasMany
    {
        return $this->hasMany(Periodo::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'current_package_id');
    }

    public function isSuspended(): bool
    {
        return in_array($this->status, ['suspended', 'canceled'], true);
    }
}
