<?php

use App\Modules\Notifications\Application\AnnouncementCampaigns;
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
