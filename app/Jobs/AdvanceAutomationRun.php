<?php

namespace App\Jobs;

use App\Services\Automation\AutomationService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AdvanceAutomationRun implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public bool $failOnTimeout = true;

    public int $uniqueFor = 420;

    public function __construct(public int $automationId)
    {
        $this->onConnection(config('automation.queue_connection'))->onQueue('automation')->afterCommit();
    }

    public function handle(AutomationService $service): void
    {
        $service->advance($this->automationId);
    }

    public function uniqueId(): string
    {
        return 'automation:'.$this->automationId;
    }

    public function failed(?\Throwable $error): void
    {
        app(AutomationService::class)->workerFailed($this->automationId);
    }
}
