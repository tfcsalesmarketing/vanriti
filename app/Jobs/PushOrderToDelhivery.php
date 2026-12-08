<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\DelhiveryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PushOrderToDelhivery implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public Order $order) {}

    public function handle(DelhiveryService $delhivery): void
    {
        if (! (bool) setting('delhivery_enabled', false)) {
            Log::info('Delhivery: Auto-manifest skipped (disabled)', ['order' => $this->order->order_number]);

            return;
        }

        try {
            $response = $delhivery->pushOrder($this->order);

            if (($response['result'] ?? '0') !== '1') {
                Log::warning('Delhivery: Auto-manifest returned failure', [
                    'order' => $this->order->order_number,
                    'message' => $delhivery->errorMessage($response),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('Delhivery: Auto-manifest job failed', [
                'order' => $this->order->order_number,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
