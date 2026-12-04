<?php

namespace App\Jobs;

use App\Services\Social\SocialDistribution;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class DeliverSocialPost implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 75;

    public int $uniqueFor = 150;

    public function __construct(public readonly int $deliveryId)
    {
        $this->onConnection(config('social.queue_connection'))->onQueue('social')->afterCommit();
    }

    public function uniqueId(): string
    {
        return 'social:'.$this->deliveryId;
    }

    public function handle(SocialDistribution $distribution): void
    {
        $distribution->deliver($this->deliveryId);
    }
}
