<?php

namespace App\Jobs;

use App\Models\AiRun;
use App\Services\Ai\AiEngine;
use App\Services\Automation\AutomationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateAiRun implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 110;

    public bool $failOnTimeout = true;

    public function __construct(public readonly int $runId)
    {
        $this->onQueue('ai');
        $this->onConnection(config('ai.queue_connection'));
        $this->afterCommit();
    }

    public function handle(AiEngine $engine): void
    {
        if (! app(AutomationService::class)->childPermitted('ai', $this->runId)) {
            return;
        }
        $engine->execute($this->runId);
    }

    public function failed(?\Throwable $error): void
    {
        AiRun::whereKey($this->runId)->whereIn('status', ['queued', 'processing'])->update(['status' => 'failed', 'error_category' => 'WORKER FAILED — OUTCOME UNKNOWN', 'error_message_redacted' => 'No automatic retry. Check the provider before a new request.', 'finished_at' => now()]);
    }
}
