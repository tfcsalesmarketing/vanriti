<?php

namespace App\Services;

use App\Models\Address;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppShippingService
{
    public function __construct(
        protected ShippingService $shippingService,
        protected DelhiveryService $delhiveryService,
    ) {}

    /**
     * Calculate WhatsApp shipping charge.
     * Business rule:
     * - Subtotal < ₹499: ₹79 delivery charge.
     * - Subtotal >= ₹499: Free delivery.
     *
     * @return array{charge: float, free_threshold: float, eligible_for_free: bool, charge_paise: int}
     */
    public function calculate(float $subtotal): array
    {
        $freeThreshold = (float) (setting('whatsapp_free_shipping_threshold', 499) ?: 499);
        $standardCharge = (float) (setting('whatsapp_shipping_charge', 79) ?: 79);

        $eligibleForFree = $subtotal >= $freeThreshold || $subtotal <= 0;
        $charge = $eligibleForFree ? 0.0 : $standardCharge;

        return [
            'charge' => round($charge, 2),
            'free_threshold' => $freeThreshold,
            'eligible_for_free' => $eligibleForFree,
            'charge_paise' => (int) round($charge * 100),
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

        // 2. If Delhivery One service is enabled and configured, check pincode serviceability
        try {
            if ($this->delhiveryService->isEnabled()) {
                $result = $this->delhiveryService->checkServiceability($pincode);
                if (isset($result['serviceable']) && $result['serviceable'] === false) {
                    return false;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Delhivery serviceability check exception in WhatsApp checkout: ' . $e->getMessage());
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
