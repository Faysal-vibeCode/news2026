<?php

namespace App\Jobs;

use App\Services\Social\SocialDistribution;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class FanOutSocialPublication implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    public int $uniqueFor = 90;

    public function __construct(public readonly int $eventId)
    {
        $this->onConnection(config('social.queue_connection'))->onQueue('social')->afterCommit();
    }

    public function uniqueId(): string
    {
        return 'social-event:'.$this->eventId;
    }

    public function handle(SocialDistribution $distribution): void
    {
        $distribution->fanOut($this->eventId);
    }
}
