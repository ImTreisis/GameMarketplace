<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ProductCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductCatalogController extends Controller
{
    public function index(Request $request, ProductCatalogService $catalog): JsonResponse
    {
        return response()->json($catalog->paginate($this->validatedFilters($request)));
    }

    public function search(Request $request, ProductCatalogService $catalog): JsonResponse
    {
        return response()->json($catalog->paginate($this->validatedFilters($request, requireSearch: true)));
    }

    public function filters(ProductCatalogService $catalog): JsonResponse
    {
        return response()->json($catalog->filters());
    }

    private function validatedFilters(Request $request, bool $requireSearch = false): array
    {
        return $request->validate([
            'q' => [$requireSearch ? 'required' : 'nullable', 'string', 'max:100'],
            'platform' => ['nullable', 'string', 'exists:platforms,slug'],
            'category' => ['nullable', 'string', 'exists:categories,slug'],
            'region' => ['nullable', 'string', 'exists:regions,code'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'gte:min_price'],
            'sort' => ['nullable', Rule::in(['popular', 'newest', 'price_asc', 'price_desc', 'relevance'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
        ]);
    }
}
