<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Return all categories with item counts and mobile category mappings.
     */
    public function index(Request $request): JsonResponse
    {
        $categories = Category::query()
            ->withCount(['menuItems as available_items_count' => fn ($q) => $q->where('is_available', true)])
            ->orderBy('name')
            ->get()
            ->map(fn (Category $category): array => ApiPayload::category($request, $category));

        return response()->json($categories);
    }
}
