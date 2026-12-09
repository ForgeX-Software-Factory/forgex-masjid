<?php

use App\Modules\Notifications\Application\AnnouncementCampaigns;
use App\Modules\Privacy\Application\ApplyRetention;
use App\Support\ProductionReadiness;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('notifications:dispatch-due', function (AnnouncementCampaigns $campaigns) {
    $started = $campaigns->dispatchAllDue();
    $requeued = $campaigns->requeueStaleDeliveries();
    $this->info("Started {$started} announcement campaign(s); re-queued {$requeued} stale delivery(ies).");
})->purpose('Queue follower notifications for announcements whose publish time has arrived');

Schedule::command('notifications:dispatch-due')->everyMinute()->withoutOverlapping();

Artisan::command('forgex:apply-retention', function (ApplyRetention $retention) {
    foreach ($retention->handle() as $key => $count) {
        $this->line("{$key}: {$count}");
    }
})->purpose('Delete or deactivate personal and operational data past its retention period');

Schedule::command('forgex:apply-retention')->dailyAt('03:15')->withoutOverlapping();

Artisan::command('forgex:check-production', function (ProductionReadiness $readiness) {
    $problems = $readiness->problems();
    foreach ($problems as $problem) {
        $this->error($problem);
    }
    if ($problems === []) {
        $this->info('Configuration looks ready for a deployed environment.');
    }

    return $problems === [] ? 0 : 1;
})->purpose('Check the deployed configuration (debug off, HTTPS, TLS database, CORS, queue)');
