<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ShiprocketCheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FastCheckoutController extends Controller
{
    public function __construct(
        protected ShiprocketCheckoutService $fastCheckout,
    ) {}

    public function ping(Request $request): JsonResponse
    {
        $result = $this->fastCheckout->pingConnection(
            $request->query('api_key') ? (string) $request->query('api_key') : null,
            $request->query('api_secret') ? (string) $request->query('api_secret') : null,
            $request->query('environment') ? (string) $request->query('environment') : null,
        );

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    public function syncCatalog(): JsonResponse
    {
        try {
            $summary = $this->fastCheckout->syncAllCatalog();

            return response()->json([
                'success' => true,
                'message' => "Synced {$summary['products']} products and {$summary['collections']} collections to Shiprocket Fast Checkout"
                    .($summary['failed'] > 0 ? " ({$summary['failed']} failed)." : '.'),
                'summary' => $summary,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
