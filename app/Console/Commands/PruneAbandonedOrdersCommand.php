<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\OrderInventoryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneAbandonedOrdersCommand extends Command
{
    protected $signature = 'orders:prune-abandoned
                            {--hours=24 : Cancel unpaid pending card orders older than this many hours}
                            {--dry-run : Report matching orders without modifying records}';

    protected $description = 'Cancel stale unpaid card checkouts and restore reserved inventory.';

    public function __construct(private OrderInventoryService $inventory)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subHours($hours);

        $orderIds = Order::query()
            ->where('payment_method', Order::PAYMENT_METHOD_CARD)
            ->where('payment_status', Order::PAYMENT_PENDING)
            ->where('status', Order::STATUS_PENDING)
            ->where('created_at', '<=', $cutoff)
            ->orderBy('id')
            ->pluck('id');

        if ($orderIds->isEmpty()) {
            $this->info("No abandoned pending card orders older than {$hours} hour(s).");

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->line("[DRY RUN] Found {$orderIds->count()} abandoned card order(s) older than {$hours} hour(s).");

            return self::SUCCESS;
        }

        $cancelledCount = 0;

        foreach ($orderIds as $orderId) {
            DB::transaction(function () use ($orderId, &$cancelledCount): void {
                $lockedOrder = Order::whereKey($orderId)->lockForUpdate()->first();

                if (
                    ! $lockedOrder
                    || $lockedOrder->payment_method !== Order::PAYMENT_METHOD_CARD
                    || $lockedOrder->payment_status !== Order::PAYMENT_PENDING
                    || $lockedOrder->status !== Order::STATUS_PENDING
                ) {
                    return;
                }

                $this->inventory->cancelOrder($lockedOrder, Order::PAYMENT_FAILED);
                $cancelledCount++;
            });
        }

        $this->info("Cancelled {$cancelledCount} abandoned pending card order(s) and restored inventory.");

        return self::SUCCESS;
    }
}
