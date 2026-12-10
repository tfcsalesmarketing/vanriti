<?php

namespace App\Services;

use App\Models\Address;

class ShippingService
{
    public function calculate(float $subtotal, ?Address $address = null, string $method = 'standard'): array
    {
        $rawThreshold = setting('free_shipping_threshold', 0);
        $rawCharge = setting('shipping_charge', 0);
        $freeThreshold = is_numeric($rawThreshold) ? max(0.0, (float) $rawThreshold) : 0.0;
        $charge = is_numeric($rawCharge) ? max(0.0, (float) $rawCharge) : 0.0;

        if ($address && ! $this->isPincodeServiceable($address->pincode)) {
            throw new \RuntimeException('We are currently not delivering to this pincode.');
        }

        $thresholdExceeded = $subtotal >= $freeThreshold || $charge <= 0;
        $shippingCharge = $method === 'express' && $charge > 0
            ? $charge + 50
            : $charge;

        if ($thresholdExceeded || $subtotal <= 0) {
            $shippingCharge = 0.0;
        }

        return [
            'method' => $method,
            'charge' => round($shippingCharge, 2),
            'free_threshold' => $freeThreshold,
            'eligible_for_free' => $thresholdExceeded,
            'estimated_days' => $method === 'express' ? '2-4' : setting('estimated_days', '3-7'),
            'serviceable' => true,
        ];
    }

    public function isPincodeServiceable(string $pincode): bool
    {
        if ((bool) setting('allow_pincode_check', true) === false) {
            return true;
        }

        $blocked = explode(',', (string) setting('blocked_pincodes', ''));

        return ! in_array($pincode, array_map('trim', $blocked), true);
    }

    public function validatePincode(string $pincode): bool
    {
        return preg_match('/^[0-9]{6}$/', $pincode) === 1;
    }
}
