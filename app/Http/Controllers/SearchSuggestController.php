<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchSuggestController extends Controller
{
    public function suggest(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json([
                'query' => $q,
                'products' => [],
                'categories' => [],
            ]);
        }

        $cleanQ = preg_replace('/[^\p{L}\p{N}\s\-]/u', '', $q);
        $term = trim($cleanQ !== '' ? $cleanQ : $q);

        // Matching products - aligned with SearchService (name, sku, short_description, search_keywords, category)
        $products = Product::query()
            ->active()
            ->where(function ($query) use ($term, $q) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$q}%")
                    ->orWhere('search_keywords', 'like', "%{$term}%")
                    ->orWhere('short_description', 'like', "%{$term}%")
                    ->orWhereHas('categories', function ($catQuery) use ($term, $q) {
                        $catQuery->where('name', 'like', "%{$term}%")
                            ->orWhere('name', 'like', "%{$q}%");
                    });

                // Support multi-word queries (e.g. "amla hair", "rose powder")
                $words = array_filter(explode(' ', $term), fn ($w) => mb_strlen($w) >= 2);
                if (count($words) > 1) {
                    $query->orWhere(function ($multi) use ($words) {
                        foreach ($words as $word) {
                            $multi->where(function ($wQ) use ($word) {
                                $wQ->where('name', 'like', "%{$word}%")
                                    ->orWhere('search_keywords', 'like', "%{$word}%")
                                    ->orWhere('short_description', 'like', "%{$word}%")
                                    ->orWhereHas('categories', fn ($c) => $c->where('name', 'like', "%{$word}%"));
                            });
                        }
                    });
                }
            })
            ->take(12)
            ->get(['id', 'name', 'search_keywords']);

        $keywords = collect();
        foreach ($products as $prod) {
            foreach (explode(',', (string) $prod->search_keywords) as $kw) {
                $kw = trim($kw);
                if ($kw !== '' && stripos($kw, $term) !== false) {
                    $keywords->push($kw);
                }
            }
            if (stripos((string) $prod->name, $term) !== false) {
                $keywords->push(trim((string) $prod->name));
            }
        }

        $keywordItems = $keywords
            ->unique(fn ($k) => mb_strtolower($k))
            ->take(8)
            ->values()
            ->map(fn ($kw) => [
                'name' => $kw,
                'url' => route('shop.index', ['q' => $kw]),
            ]);

        return response()->json([
            'query' => $q,
            'products' => [],
            'categories' => $keywordItems,
        ]);
    }
}
