<?php

namespace App\Console\Commands;

use App\Models\PurchaseOrder;
use App\Services\PurchaseService;
use Illuminate\Console\Command;

class ExpireUnpaidInvoices extends Command
{
    protected $signature = 'invoices:expire {--dry-run : Count expired unpaid invoices without cancelling them}';

    protected $description = 'Automatically cancel unpaid invoices 24 hours after creation';

    public function handle(PurchaseService $service): int
    {
        $query = PurchaseOrder::query()
            ->where('status', 'pending')
            ->where('created_at', '<=', now()->subHours(24))
            ->orderBy('id');

        if ($this->option('dry-run')) {
            $this->info($query->count().' unpaid invoice(s) are ready to expire.');
            return self::SUCCESS;
        }

        $expired = 0;
        $query->chunkById(100, function ($orders) use ($service, &$expired): void {
            foreach ($orders as $order) {
                if ($service->expireUnpaid($order)) {
                    $expired++;
                }
            }
        });

        $this->info($expired.' unpaid invoice(s) automatically cancelled.');
        return self::SUCCESS;
    }
}
