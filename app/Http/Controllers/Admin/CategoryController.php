<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * The number of categories listed on each page.
     */
    private const int CategoriesPerPage = 10;

    /**
     * List the categories, optionally filtered by name.
     */
    public function index(Request $request): View
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';

        $categories = Category::query()
            ->withCount('complaints')
            ->when($search !== '', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(self::CategoriesPerPage)
            ->withQueryString();

        return view('admin.categories.index', [
            'categories' => $categories,
            'search' => $search,
        ]);
    }

    /**
     * Show the form for creating a category.
     */
    public function create(): View
    {
        return view('admin.categories.create');
    }

    /**
     * Store a new category.
     */
    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated());

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Kategori berjaya ditambah.');
    }

    /**
     * Show the form for editing a category.
     */
    public function edit(string $category): View
    {
        return view('admin.categories.edit', [
            'category' => Category::findOrFail($category),
        ]);
    }

    /**
     * Update a category.
     */
    public function update(UpdateCategoryRequest $request, string $category): RedirectResponse
    {
        Category::findOrFail($category)->update($request->validated());

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Kategori berjaya dikemaskini.');
    }

    /**
     * Soft delete a category that has no active complaints.
     */
    public function destroy(string $category): RedirectResponse
    {
        $category = Category::findOrFail($category);

        if ($category->complaints()->exists()) {
            return redirect()
                ->route('admin.categories.index')
                ->with('error', "Kategori \"{$category->name}\" tidak boleh dipadam kerana masih mempunyai aduan aktif.");
        }

        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Kategori berjaya dipadam.');
    }
}
