<?php

use App\Services\DiscordBotService;
use App\Services\DiscordCustomerRoleSync;
use App\Services\DiscordJoinService;
use App\Services\DiscordMemberDashboard;
use App\Services\DiscordOperationsDelivery;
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

Artisan::command('discord:publish-member-dashboard', function (DiscordMemberDashboard $dashboard, DiscordBotService $bot): int {
    try {
        $dashboard->publish($bot);
    } catch (RuntimeException $error) {
        $this->error($error->getMessage());

        return 1;
    }

    return 0;
})->purpose('Update the managed Discord member dashboard after deployment');

Schedule::command('discord:publish-member-dashboard')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('discord:reconcile-customers', function (DiscordCustomerRoleSync $sync): int {
    try {
        $this->info('Roles pelanggan berubah: '.$sync->run());
    } catch (RuntimeException $error) {
        $this->error($error->getMessage());

        return 1;
    }

    return 0;
})->purpose('Reconcile only the Discord customer role owned by the integration');

Schedule::command('discord:reconcile-customers')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('discord:deliver-operations', function (DiscordOperationsDelivery $delivery): int {
    try {
        $this->info('Event operasional terkirim: '.$delivery->run());
    } catch (RuntimeException $error) {
        $this->error($error->getMessage());

        return 1;
    }

    return 0;
})->purpose('Deliver allowlisted committed events to verified private Discord destinations');

Schedule::command('discord:deliver-operations')->everyMinute()->withoutOverlapping();
