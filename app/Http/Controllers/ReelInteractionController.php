<?php

namespace App\Http\Controllers;

use App\Models\InstagramReel;
use Illuminate\Http\JsonResponse;

class ReelInteractionController extends Controller
{
    public function like(InstagramReel $reel): JsonResponse
    {
        $reel->increment('likes_count');

        return response()->json([
            'success' => true,
            'likes' => (int) $reel->fresh()->likes_count,
        ]);
    }

    public function share(InstagramReel $reel): JsonResponse
    {
        $reel->increment('shares_count');

        return response()->json([
            'success' => true,
            'shares' => (int) $reel->fresh()->shares_count,
        ]);
    }

    public function view(InstagramReel $reel): JsonResponse
    {
        $raw = trim((string) ($reel->views_count ?? ''));
        if ($raw === '' || is_numeric($raw)) {
            $next = ((int) $raw) + 1;
            $reel->update(['views_count' => (string) $next]);
        }

        return response()->json([
            'success' => true,
            'views' => (string) ($reel->fresh()->views_count ?? '1'),
        ]);
    }
}

