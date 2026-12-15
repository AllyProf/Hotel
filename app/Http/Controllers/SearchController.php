<?php

namespace App\Http\Controllers;

use App\Services\GlobalSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __construct(
        private GlobalSearchService $search,
    ) {}

    public function suggest(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $suggestions = $this->search->suggest($request->user(), $query, 12);

        return response()->json([
            'query' => $query,
            'suggestions' => $suggestions,
        ]);
    }
}
