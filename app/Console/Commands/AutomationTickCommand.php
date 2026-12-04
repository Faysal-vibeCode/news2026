<?php

namespace App\Console\Commands;

use App\Services\Automation\AutomationService;
use Illuminate\Console\Command;

class AutomationTickCommand extends Command
{
    protected $signature = 'news:automation-tick';

    protected $description = 'Reserve due automation work and advance safe stages; existing live gates remain authoritative';

    public function handle(AutomationService $service): int
    {
        $this->line(json_encode($service->tick(), JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
