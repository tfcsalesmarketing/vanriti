<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\ShiprocketCheckoutService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncFastCheckoutOrdersCommand extends Command
{
    protected $signature = 'fast-checkout:sync-orders {--hours=24 : Look back window in hours}';

    protected $description = 'Failsafe poll for recent SUCCESS orders from Shiprocket Fast Checkout';

    public function handle(ShiprocketCheckoutService $fastCheckout): int
    {
        if (! $fastCheckout->isEnabled()) {
            return self::SUCCESS;
        }

        $hours = max(1, (int) $this->option('hours'));
        $end = now('UTC');
        $start = $end->copy()->subHours($hours);

        $synced = 0;
        $page = 0;

        do {
            $list = $fastCheckout->fetchOrderList($start, $end, 'SUCCESS', 100, $page);
            $rows = $list['result']['data'] ?? [];
            if (! is_array($rows) || $rows === []) {
                break;
            }

            foreach ($rows as $row) {
                $srOrderId = trim((string) ($row['id'] ?? ''));
                if ($srOrderId === '' || Order::where('fast_checkout_order_id', $srOrderId)->exists()) {
                    continue;
                }

                try {
                    $details = $fastCheckout->fetchOrderDetails($srOrderId);
                    if (! ($details['ok'] ?? false) || ! is_array($details['result'] ?? null)) {
                        continue;
                    }

                    $res = $fastCheckout->reconcileOrder($details['result'], 'failsafe_cron');
                    if (($res['status'] ?? '') === 'created') {
                        $synced++;
                    }
                } catch (\Throwable $e) {
                    Log::warning('Fast Checkout failsafe sync error', [
                        'order_id' => $srOrderId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $page++;
        } while (count($rows) >= 100);

        $this->info("Fast Checkout failsafe sync processed {$synced} missing order(s).");

        return self::SUCCESS;
    }
}
