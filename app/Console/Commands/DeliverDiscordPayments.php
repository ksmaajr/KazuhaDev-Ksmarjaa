<?php

namespace App\Console\Commands;

use App\Services\DiscordPaymentDelivery;
use Illuminate\Console\Command;
use RuntimeException;

class DeliverDiscordPayments extends Command
{
    protected $signature = 'discord:deliver-payments';

    protected $description = 'Deliver committed KazuhaDev payment notifications to Discord';

    public function handle(DiscordPaymentDelivery $delivery): int
    {
        try {
            $this->info('Discord payments delivered: '.$delivery->run());
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
