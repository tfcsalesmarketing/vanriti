<?php

namespace App\Console\Commands;

use App\Services\ShiprocketCheckoutService;
use Illuminate\Console\Command;

class SyncFastCheckoutCatalogCommand extends Command
{
    protected $signature = 'fast-checkout:sync-catalog';

    protected $description = 'Push active Vanriti collections and products to Shiprocket Fast Checkout Catalog Webhooks';

    public function handle(ShiprocketCheckoutService $fastCheckout): int
    {
        if (! $fastCheckout->isEnabled()) {
            $this->warn('Shiprocket Fast Checkout is disabled or missing credentials.');

            return self::SUCCESS;
        }

        $summary = $fastCheckout->syncAllCatalog();

        $this->info("Catalog sync completed: {$summary['products']} products, {$summary['collections']} collections ({$summary['failed']} failed).");

        return $summary['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
