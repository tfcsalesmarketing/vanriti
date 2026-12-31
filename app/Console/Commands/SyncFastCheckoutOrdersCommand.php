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
                $srOrderId = trim((string) ($row['id'] ?? $row['order_id'] ?? ''));
                $fastrrId = trim((string) ($row['fastrr_order_id'] ?? ''));
                $cartId = trim((string) ($row['cart_id'] ?? $row['fastrr_cart_id'] ?? ''));

                $ids = array_values(array_unique(array_filter([
                    $srOrderId,
                    trim((string) ($row['order_id'] ?? '')),
                    $fastrrId,
                ])));

                if ($ids === [] && $cartId === '') {
                    continue;
                }

                // Skip ANY order already in DB (including CANCELLED orders — never re-create!)
                $alreadyExists = Order::query()->where(function ($q) use ($ids, $cartId, $fastrrId) {
                    if ($ids !== []) {
                        $q->whereIn('fast_checkout_order_id', $ids);
                    }
                    if ($cartId !== '') {
                        $q->orWhere('fast_checkout_cart_id', $cartId);
                    }
                    if ($fastrrId !== '') {
                        $q->orWhere('internal_notes', 'like', '%Fastrr Order #'.$fastrrId.'%');
                    }
                })->exists();

                if ($alreadyExists) {
                    continue;
                }

                // Also skip orders previously imported & later deleted from `orders`
                $registryKeys = array_values(array_unique(array_filter(array_merge(
                    array_map(fn (string $id) => 'fc_ord_'.$id, $ids),
                    $cartId !== '' ? ['fc_cart_'.$cartId] : []
                ))));
                if ($registryKeys !== [] && \App\Models\WhatsAppWebhookLog::whereIn('message_id', $registryKeys)->where('event_type', 'fc_order_imported')->exists()) {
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
