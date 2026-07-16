<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\PeriodoGenerator;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Console\Command;

class GeneratePeriodos extends Command
{
    protected $signature = 'app:generate-periodos';

    protected $description = 'Genera el siguiente periodo para cada tenant activo cuya cadencia ya lo requiera';

    public function handle(PeriodoGenerator $generator, CurrentTenant $currentTenant): int
    {
        Tenant::query()
            ->whereIn('status', ['trialing', 'active'])
            ->whereNotNull('next_period_starts_at')
            ->where('next_period_starts_at', '<=', now()->toDateString())
            ->each(function (Tenant $tenant) use ($generator, $currentTenant) {
                $currentTenant->set($tenant->id);

                try {
                    $periodo = $generator->generateNext($tenant);
                    $this->info("Tenant {$tenant->id} ({$tenant->name}): generado periodo #{$periodo->id}.");
                } finally {
                    $currentTenant->clear();
                }
            });

        return self::SUCCESS;
    }
}
