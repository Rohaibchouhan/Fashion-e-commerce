<?php

namespace App\Http\Controllers\Api\V1\Categories;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function homepageSlider(Request $request): JsonResponse
    {
        $showAll = Setting::get('show_all_homepage_categories', true);

        $query = Category::where('is_active', true);

        if (!$showAll) {
            $query->where('show_in_homepage_slider', true);
        }

        $categories = $query->orderBy('sort_order')
            ->orderBy('name')
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->get();

        return response()->json([
            'success' => true,
            'data' => CategoryResource::collection($categories),
            'meta' => [
                'show_all' => (bool) $showAll,
                'count' => $categories->count(),
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Category::where('is_active', true);

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        if ($request->boolean('flat') || $request->boolean('strip')) {
            $query->orderBy('sort_order')->orderBy('name');
        } else {
            $query->with(['children' => fn ($q) => $q->withCount(['products' => fn ($pq) => $pq->where('is_active', true)])])
                ->whereNull('parent_id')
                ->orderBy('sort_order');
        }

        if ($request->has('gender') && $request->gender !== 'all') {
            $query->whereIn('gender', [$request->gender, 'all', 'unisex']);
        }

        $categories = $query->withCount(['products' => fn ($q) => $q->where('is_active', true)])->get();

        return response()->json([
            'success' => true,
            'data' => CategoryResource::collection($categories),
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $category = Category::with(['children', 'parent'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if (!$category) {
            return response()->json(['success' => false, 'message' => 'Category not found.'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new CategoryResource($category),
        ]);
    }
}

