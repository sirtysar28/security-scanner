<?php

namespace App\Jobs;

use App\Models\Scan;
use App\Models\Website;
use App\Services\Scanner\ScanOrchestrator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RunScanJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1800;

    public function __construct(
        public Website $website,
        public string $scanType = 'full',
        public string $trigger = 'manual'
    ) {}

    public function handle(ScanOrchestrator $orchestrator): void
    {
        Log::info("Scan start: {$this->website->domain} ({$this->scanType}/{$this->trigger})");
        $scan = $orchestrator->run($this->website, $this->scanType, $this->trigger);
        Log::info("Scan done: {$scan->code} score={$scan->score} threats={$scan->threats_found}");
    }
}
