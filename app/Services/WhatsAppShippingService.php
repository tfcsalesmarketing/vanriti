<?php

namespace App\Services;

use App\Models\Address;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppShippingService
{
    public function __construct(
        protected ShippingService $shippingService,
        // protected DelhiveryService $delhiveryService,
        protected ShipMojoService $shipMojoService,
    ) {}

    /**
     * Calculate WhatsApp shipping charge.
     * Business rule: Delivery is FREE (₹0) across all WhatsApp orders.
     *
     * @return array{charge: float, free_threshold: float, eligible_for_free: bool, charge_paise: int}
     */
    public function calculate(float $subtotal): array
    {
        return [
            'charge' => 0.0,
            'free_threshold' => 0.0,
            'eligible_for_free' => true,
            'charge_paise' => 0,
        ];
    }

    /**
     * Validate 6-digit Indian PIN code format.
     */
    public function isValidPincodeFormat(string $pincode): bool
    {
        return (bool) preg_match('/^[0-9]{6}$/', trim($pincode));
    }

    /**
     * Check if delivery is serviceable to this PIN code.
     */
    public function isServiceable(string $pincode): bool
    {
        if (! $this->isValidPincodeFormat($pincode)) {
            return false;
        }

        // 1. Core blocked pincodes / allow_pincode_check setting
        if (! $this->shippingService->isPincodeServiceable($pincode)) {
            return false;
        }

        // 2. If ShipMojo courier service is enabled and configured, check serviceability
        try {
            if ((bool) setting('shipmojo_enabled', false) && ! empty(setting('shipmojo_public_key', ''))) {
                $pickupPincode = (string) setting('shipmojo_pickup_pincode', '110001');
                if ($pickupPincode !== '') {
                    $result = $this->shipMojoService->checkServiceability($pickupPincode, $pincode);
                    if (isset($result['status']) && $result['status'] === false) {
                        return false;
                    }
                }
            }
            // Delhivery One (paused)
            // if ($this->delhiveryService->isEnabled()) {
            //     $result = $this->delhiveryService->checkServiceability($pincode);
            //     if (isset($result['serviceable']) && $result['serviceable'] === false) {
            //         return false;
            //     }
            // }
        } catch (\Throwable $e) {
            Log::warning('ShipMojo serviceability check exception in WhatsApp checkout: ' . $e->getMessage());
        }

        return true;
    }

    /**
     * Best-effort lookup of City and State for an Indian PIN code.
     *
     * @return array{city: ?string, state: ?string}
     */
    public function lookupPostalDetails(string $pincode): array
    {
        if (! $this->isValidPincodeFormat($pincode)) {
            return ['city' => null, 'state' => null];
        }

        try {
            $loc = app(PincodeService::class)->resolveLocation($pincode);

            return [
                'city' => ! empty($loc['city']) ? $loc['city'] : null,
                'state' => ! empty($loc['state']) ? $loc['state'] : null,
            ];
        } catch (\Throwable) {
            return ['city' => null, 'state' => null];
        }
    }
}
