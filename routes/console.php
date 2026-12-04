<?php

use App\Models\LicenseEvent;
use App\Models\ShortlinkActivity;
use App\Services\DiscordChannelPanels;
use App\Services\DiscordCustomerRoleSync;
use App\Services\DiscordJoinService;
use App\Services\DiscordOperationsDelivery;
use App\Services\DiscordPublicOrderDelivery;
use App\Services\DiscordToolUpdateDelivery;
use App\Support\ExchangeRates;
use App\Support\PaypalSettings;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('payments:refresh-exchange-rates', function (): int {
    $failed = false;
    foreach (array_unique(['USD', PaypalSettings::currency()]) as $currency) {
        try {
            ExchangeRates::refreshIdrQuote($currency);
            $quote = ExchangeRates::idrQuote($currency);
            $this->info($currency.'/IDR '.$quote['rate'].' ('.$quote['date'].')');
        } catch (\Throwable $exception) {
            report($exception);
            $this->error('Unable to refresh '.$currency.'/IDR.');
            $failed = true;
        }
    }

    return $failed ? 1 : 0;
})->purpose('Refresh the payment exchange-rate reference');
Schedule::command('payments:refresh-exchange-rates')->hourly()->withoutOverlapping();

Schedule::command('invoices:expire')->everyMinute()->withoutOverlapping();

Artisan::command('shortlink:prune-errors', function (): void {
    ShortlinkActivity::whereIn('event', ['provider_unauthorized', 'provider_unavailable', 'verification_failed'])
        ->where('created_at', '<', now()->subDays(90))->delete();
})->purpose('Remove ShortLink verification errors older than 90 days');

Schedule::command('shortlink:prune-errors')->daily()->withoutOverlapping();

Schedule::command('discord:deliver-payments')->everyMinute()->withoutOverlapping();

Artisan::command('discord:deliver-public-orders {--diagnose}', function (DiscordPublicOrderDelivery $delivery): int {
    if ($this->option('diagnose')) {
        $since = config('discord.public_orders.since');
        $enabled = filled(config('discord.public_orders.channel_id')) && filled($since);
        $this->info('Public order feed configuration: '.($enabled ? 'enabled' : 'disabled'));
        if ($enabled) {
            $counts = LicenseEvent::query()->whereIn('action', DiscordPublicOrderDelivery::EVENTS)
                ->where('created_at', '>=', $since)->selectRaw('action, count(*) as total')->groupBy('action')->pluck('total', 'action');
            foreach (DiscordPublicOrderDelivery::EVENTS as $action) {
                $this->line($action.': '.($counts[$action] ?? 0));
            }
        }

        return 0;
    }
    try {
        $this->info('Public order notices delivered: '.$delivery->run());
    } catch (RuntimeException $error) {
        $this->error($error->getMessage());

        return 1;
    }

    return 0;
})->purpose('Publish anonymous verified production order notices');

Schedule::command('discord:deliver-public-orders')->everyMinute()->withoutOverlapping();

Artisan::command('discord:deliver-tool-updates', function (DiscordToolUpdateDelivery $delivery): int {
    try {
        $this->info('Discord tool updates delivered: '.$delivery->run());
    } catch (RuntimeException $error) {
        $this->error($error->getMessage());

        return 1;
    }

    return 0;
})->purpose('Deliver committed tool releases and maintenance announcements');

Schedule::command('discord:deliver-tool-updates')->everyMinute()->withoutOverlapping();

Artisan::command('discord:record-deployment {commit}', function (): int {
    $commit = $this->argument('commit');
    if (! is_string($commit) || ! preg_match('/\A[a-f0-9]{7,40}\z/i', $commit)) {
        $this->error('Use a valid Git commit identifier.');

        return 1;
    }
    LicenseEvent::create(['action' => 'deployment_completed', 'metadata' => ['commit' => strtolower($commit)]]);
    $this->info('Deployment recorded.');

    return 0;
})->purpose('Record a successful deployment from a trusted VPS deployment script');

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
