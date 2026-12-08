<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Shipment;
use App\Services\DelhiveryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncDelhiveryTrackingCommand extends Command
{
    protected $signature = 'delhivery:sync-tracking {--order= : Specific order number to synchronize}';

    protected $description = 'Synchronize tracking details and delivery statuses with Delhivery One';

    public function handle(DelhiveryService $delhivery): int
    {
        if (! (bool) setting('delhivery_enabled', false)) {
            $this->warn('Delhivery One integration is disabled in settings. Skipping sync.');

            return self::SUCCESS;
        }

        $orderNumber = $this->option('order');

        if (! empty($orderNumber)) {
            $order = Order::where('order_number', $orderNumber)->first();

            if (! $order) {
                $this->error("Order '{$orderNumber}' not found.");

                return self::FAILURE;
            }

            return $this->syncSingleOrder($delhivery, $order);
        }

        $shipments = Shipment::query()
            ->where(function ($q) {
                $q->whereNotNull('delhivery_pushed_at')
                    ->orWhereNotNull('awb_number');
            })
            ->whereNotIn('status', ['delivered', 'cancelled', 'returned', 'failed'])
            ->whereHas('order', function ($query) {
                $query->where('created_at', '>=', now()->subDays(30));
            })
            ->with('order')
            ->orderBy('id', 'desc')
            ->limit(100)
            ->get();

        if ($shipments->isEmpty()) {
            $this->info('No active Delhivery shipments requiring tracking sync.');

            return self::SUCCESS;
        }

        $this->info("Found {$shipments->count()} active shipment(s) to synchronize with Delhivery One.");

        $synced = 0;
        $failed = 0;

        foreach ($shipments as $shipment) {
            $order = $shipment->order;
            if (! $order) {
                continue;
            }

            try {
                $result = $delhivery->syncTracking($order);
                $status = $result['data']['current_status'] ?? 'Updated';
                $this->line("  [OK] Order {$order->order_number}: Status -> {$status}");
                $synced++;
            } catch (\Throwable $e) {
                $this->line("  [SKIP] Order {$order->order_number}: ".$e->getMessage());
                Log::warning('Delhivery scheduled tracking sync failed for order', [
                    'order' => $order->order_number,
                    'error' => $e->getMessage(),
                ]);
                $failed++;
            }
        }

        $this->info("Delhivery tracking sync completed: {$synced} synced, {$failed} skipped/failed.");

        return self::SUCCESS;
    }

    protected function syncSingleOrder(DelhiveryService $delhivery, Order $order): int
    {
        $this->info("Synchronizing Order {$order->order_number} with Delhivery One...");

        try {
            $result = $delhivery->syncTracking($order);
            $status = $result['data']['current_status'] ?? 'Updated';
            $awb = $order->shipments()->latest('id')->first()?->awb_number ?? 'N/A';
            $trackingUrl = $order->tracking_url ?? 'N/A';

            $this->info("Successfully synced Order {$order->order_number}!");
            $this->line("  Status: {$status}");
            $this->line("  AWB: {$awb}");
            $this->line("  Tracking URL: {$trackingUrl}");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("Failed to sync Order {$order->order_number}: ".$e->getMessage());

            return self::FAILURE;
        }
    }
}
