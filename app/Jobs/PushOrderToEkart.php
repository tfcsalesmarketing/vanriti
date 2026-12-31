<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\EkartService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PushOrderToEkart implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public Order $order) {}

    public function handle(EkartService $ekart): void
    {
        if (! $ekart->isEnabled()) {
            return;
        }

        $order = $this->order->fresh(['items', 'user', 'shipments']);
        if (! $order || in_array($order->order_status, ['cancelled', 'failed', 'delivered'], true)) {
            return;
        }

        $result = $ekart->createShipment($order);

        if (! ($result['success'] ?? false)) {
            Log::warning('PushOrderToEkart job failed', [
                'order' => $order->order_number,
                'error' => $ekart->errorMessage($result),
            ]);
        }
    }
}
