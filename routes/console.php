<?php

use App\Services\DiscordJoinService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('invoices:prune')->everyMinute()->withoutOverlapping();

Schedule::command('discord:deliver-payments')->everyMinute()->withoutOverlapping();

Artisan::command('discord:sync-join-roles', function (DiscordJoinService $join): int {
    try {
        $this->info('Community roles granted: '.$join->syncRoles());
    } catch (RuntimeException $error) {
        $this->error($error->getMessage());

        return 1;
    }

    return 0;
})->purpose('Grant Community Member after reviewed Discord applications');

Schedule::command('discord:sync-join-roles')->everyMinute()->withoutOverlapping();
