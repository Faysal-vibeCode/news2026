<?php

namespace App\Jobs;

use App\Models\ResearchRequest;
use App\Services\Automation\AutomationService;
use App\Services\Research\ResearchService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DiscoverResearch implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 150;

    public bool $failOnTimeout = true;

    public function __construct(public int $researchId)
    {
        $this->onConnection(config('research.queue_connection'))->onQueue('research')->afterCommit();
    }

    public function handle(ResearchService $service): void
    {
        if (! app(AutomationService::class)->childPermitted('research', $this->researchId)) {
            return;
        }
        $service->execute($this->researchId);
    }

    public function failed(?\Throwable $error): void
    {
        ResearchRequest::whereKey($this->researchId)->whereIn('status', ['queued', 'processing'])->update(['status' => 'failed', 'error_category' => 'WORKER FAILED — REVIEW BEFORE REPEATING', 'finished_at' => now()]);
    }
}
