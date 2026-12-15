<?php

use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$keep = 14;
$time = '02:15';
$enabled = true;
try {
    $backup = app(PlatformSettingsService::class)->backup();
    $keep = max(1, (int) ($backup['keep_days'] ?? 14));
    $time = (string) ($backup['schedule_time'] ?? '02:15');
    $enabled = (bool) ($backup['enabled'] ?? true);
    if (! preg_match('/^\d{2}:\d{2}$/', $time)) {
        $time = '02:15';
    }
} catch (\Throwable) {
    //
}

if ($enabled) {
    Schedule::command('hotel:backup-database --keep='.$keep)->dailyAt($time);
}

Schedule::command('hotel:prune-audit-events')->weeklyOn(0, '03:30');
Schedule::command('hotel:expire-staff-invitations')->hourly();
Schedule::command('hotel:ops-sync')->hourly();
