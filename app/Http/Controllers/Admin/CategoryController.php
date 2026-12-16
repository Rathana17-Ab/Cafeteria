<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Support\ImageUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $allCategories = Category::withCount([
            'menuItems',
            'menuItems as available_items_count' => fn ($q) => $q->where('is_available', true),
        ])->get();

        $topCategory = $allCategories->sortByDesc('menu_items_count')->first();

        $stats = [
            'total' => $allCategories->count(),
            'total_dishes' => (int) $allCategories->sum('menu_items_count'),
            'populated' => $allCategories->where('menu_items_count', '>', 0)->count(),
            'empty' => $allCategories->where('menu_items_count', 0)->count(),
            'with_cover' => $allCategories->filter(fn (Category $cat): bool => filled($cat->image_url))->count(),
            'top_name' => $topCategory?->name,
            'top_count' => (int) ($topCategory?->menu_items_count ?? 0),
        ];

        $query = Category::withCount([
            'menuItems',
            'menuItems as available_items_count' => fn ($q) => $q->where('is_available', true),
        ]);

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where('name', 'like', "%{$search}%");
        }

        $coverage = $request->string('coverage')->value();
        if ($coverage === 'populated') {
            $query->has('menuItems');
        } elseif ($coverage === 'empty') {
            $query->doesntHave('menuItems');
        }

        $cover = $request->string('cover')->value();
        if ($cover === 'with_cover') {
            $query->whereNotNull('image_url')->where('image_url', '!=', '');
        } elseif ($cover === 'missing_cover') {
            $query->where(function ($q): void {
                $q->whereNull('image_url')->orWhere('image_url', '');
            });
        }

        $sort = $request->string('sort')->value();
        if ($sort === 'dishes_desc') {
            $query->orderByDesc('menu_items_count')->orderBy('name');
        } elseif ($sort === 'newest') {
            $query->latest()->orderBy('name');
        } else {
            $query->orderBy('name');
        }

        $categories = $query->paginate(15)->withQueryString();

        return view('admin.categories.index', compact('categories', 'stats'));
    }

    public function create(): View
    {
        return view('admin.categories.create');
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        Category::create([
            'name' => $request->name,
            'image_url' => ImageUpload::resolve($request, 'categories'),
        ]);

        return redirect()->route('admin.categories.index')->with('success', 'Category created successfully!');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update([
            'name' => $request->name,
            'image_url' => ImageUpload::resolve($request, 'categories', $category->image_url),
        ]);

        return redirect()->route('admin.categories.index')->with('success', 'Category updated successfully!');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->menuItems()->count() > 0) {
            return back()->with('error', 'Cannot delete category with existing menu items!');
        }

        ImageUpload::deleteLocalIfOwned($category->image_url);
        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted successfully!');
    }
}
