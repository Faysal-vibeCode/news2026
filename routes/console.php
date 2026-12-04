<?php

use App\Services\Automation\AutomationConfiguration;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('news:automation-tick')->everyMinute()->name('news-automation-tick')->withoutOverlapping(6)->onOneServer();
Schedule::command('news:social-tick')->everyMinute()->name('news-social-tick')->withoutOverlapping(6)->onOneServer();
Schedule::command('news:retention-dry-run')->dailyAt('00:15')->timezone('UTC')->name('news-retention-preview')->withoutOverlapping(6)->onOneServer()->when(fn () => app(AutomationConfiguration::class)->current()['enabled']);
