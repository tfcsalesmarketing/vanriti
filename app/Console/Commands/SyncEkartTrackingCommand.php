<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\EkartService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncEkartTrackingCommand extends Command
{
    protected $signature = 'ekart:sync-tracking {--limit=100 : Max orders to sync per run}';

    protected $description = 'Sync tracking status and scan history for active Ekart Elite shipments.';

    public function handle(EkartService $ekart): int
    {
        if (! $ekart->isEnabled()) {
            $this->info('Ekart Logistics is not enabled or configured. Skipping sync.');

            return self::SUCCESS;
        }

        $limit = max(1, (int) $this->option('limit'));

        $orders = Order::whereNotIn('order_status', ['delivered', 'cancelled', 'failed'])
            ->whereHas('shipments', function ($q) {
                $q->whereNotNull('ekart_tracking_id')
                    ->whereNotIn('status', ['delivered', 'returned', 'failed']);
            })
            ->with('shipments')
            ->limit($limit)
            ->get();

        $synced = 0;
        $failed = 0;

        foreach ($orders as $order) {
            try {
                $ekart->syncTracking($order);
                $synced++;
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('ekart:sync-tracking failed for order', [
                    'order' => $order->order_number,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Ekart sync complete: {$synced} synced, {$failed} failed.");

        return self::SUCCESS;
    }
}
