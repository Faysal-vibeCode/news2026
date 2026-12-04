<?php

namespace App\Console\Commands;

use App\Services\Social\SocialDistribution;
use Illuminate\Console\Command;

final class SocialTickCommand extends Command
{
    protected $signature = 'news:social-tick';

    protected $description = 'Recover social outbox records and dispatch due authorized deliveries';

    public function handle(SocialDistribution $distribution): int
    {
        $this->line(json_encode($distribution->tick(), JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
