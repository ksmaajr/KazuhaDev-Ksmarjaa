<?php

use App\Services\DiscordChannelPanels;
use App\Services\DiscordCustomerRoleSync;
use App\Services\DiscordJoinService;
use App\Services\DiscordOperationsDelivery;
use App\Services\DiscordPublicOrderDelivery;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('invoices:prune')->everyMinute()->withoutOverlapping();

Schedule::command('discord:deliver-payments')->everyMinute()->withoutOverlapping();

Artisan::command('discord:deliver-public-orders', function (DiscordPublicOrderDelivery $delivery): int {
    try {
        $this->info('Public order notices delivered: '.$delivery->run());
    } catch (RuntimeException $error) {
        $this->error($error->getMessage());

        return 1;
    }

    return 0;
})->purpose('Publish anonymous verified production order notices');

Schedule::command('discord:deliver-public-orders')->everyMinute()->withoutOverlapping();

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

Artisan::command('discord:auto-approve-members', function (DiscordJoinService $join): int {
    try {
        $this->info('Community roles granted: '.$join->approveMembers());
    } catch (RuntimeException $error) {
        $this->error($error->getMessage());

        return 1;
    }

    return 0;
})->purpose('Grant Community Member to members who have passed screening');

Schedule::command('discord:auto-approve-members')->everyTenSeconds()->withoutOverlapping();

Artisan::command('discord:publish-panels {--channel=} {--apply}', function (DiscordChannelPanels $panels): int {
    $channel = $this->option('channel');
    if (! $this->option('apply')) {
        $definitions = $panels->definitions();
        if ($channel !== null && ! isset($definitions[$channel])) {
            $this->error('Nama panel tidak terdaftar.');

            return 1;
        }
        $this->table(['Kanal', 'Pesan', 'Jumlah tombol'], collect($definitions)
            ->filter(fn (array $panel, string $name): bool => $channel === null || $channel === $name)
            ->map(fn (array $panel, string $name): array => [$name, $panel['message'], count($panel['buttons'])])->values()->all());

        return 0;
    }
    try {
        $updated = $panels->publish($channel);
        $this->info('Panel diperbarui: '.count($updated));
    } catch (RuntimeException $error) {
        $this->error($error->getMessage());

        return 1;
    }

    return 0;
})->purpose('Preview and explicitly publish buttons to existing Discord panels');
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
