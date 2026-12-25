<?php

namespace App\Console\Commands;

use App\Services\Monitoring\MonitorScheduler;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class RunWebsiteMonitoring extends Command
{
    protected $signature = 'site-manager:monitor {--limit=5 : Maximum checks per run (1–5)}';

    protected $description = 'Process due explicitly authorized public website checks and bounded retention';

    public function handle(MonitorScheduler $scheduler): int
    {
        $limit = max(1, min(5, (int) $this->option('limit')));
        $lock = Cache::lock('site-manager-monitor-run', 90);
        if (! $lock->get()) {
            $this->info('A monitoring batch is already running.');

            return self::SUCCESS;
        }
        $count = 0;
        $start = microtime(true);
        try {
            while ($count < $limit && microtime(true) - $start < 30 && $scheduler->runOne()) {
                $count++;
            }
            $scheduler->prune();
        } finally {
            $lock->release();
        }
        $this->info('Processed '.$count.' monitoring claim(s).');

        return self::SUCCESS;
    }
}
