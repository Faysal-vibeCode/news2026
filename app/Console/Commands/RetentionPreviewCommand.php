<?php

namespace App\Console\Commands;

use App\Services\Automation\RetentionService;
use Illuminate\Console\Command;

class RetentionPreviewCommand extends Command
{
    protected $signature = 'news:retention-dry-run {--anchor=undecided : Proposed timing scenario only, not policy approval}';

    protected $description = 'Read-only seven-day retention preview; never deletes records or media';

    public function handle(RetentionService $service): int
    {
        if (! in_array($this->option('anchor'), RetentionService::ANCHORS, true)) {
            $this->error('Unsupported preview anchor.');

            return self::INVALID;
        }
        $this->line(json_encode($service->preview($this->option('anchor')), JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
