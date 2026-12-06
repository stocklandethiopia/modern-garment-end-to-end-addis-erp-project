<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Localization\RegulatorySourceMonitorService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class MonitorOfficialRegulatorySources extends Command
{
    protected $signature = 'regulatory:monitor-official-sources {--tenant= : Run for one tenant UUID only}';

    protected $description = 'Poll opted-in allowlisted official regulatory sources and record immutable fingerprint observations';

    public function handle(RegulatorySourceMonitorService $monitor): int
    {
        $tenantId = $this->option('tenant');
        if ($tenantId !== null && ! Str::isUuid((string) $tenantId)) {
            $this->error('The --tenant option must be a tenant UUID.');

            return self::INVALID;
        }

        $connection = DB::connection('pgsql');
        $lockName = 'modern-garment-erp:regulatory-official-source-monitor';
        $lock = $connection->selectOne('SELECT pg_try_advisory_lock(hashtext(?)) AS acquired', [$lockName]);
        $acquired = in_array($lock?->acquired, [true, 1, '1', 't', 'true'], true);

        if (! $acquired) {
            $this->info('Another official-source monitoring run already holds the database lock.');

            return self::SUCCESS;
        }

        try {
            $summary = $monitor->runDue($tenantId === null ? null : (string) $tenantId);
            $this->info('Official-source monitoring completed: '.json_encode($summary, JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Official-source monitoring could not complete. Review protected application logs.');

            return self::FAILURE;
        } finally {
            $connection->selectOne('SELECT pg_advisory_unlock(hashtext(?)) AS released', [$lockName]);
        }
    }
}
