<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Category::class);

        $categories = Category::whereNull('id_parent')
            ->with('children')
            ->orderBy('name')
            ->get();

        return view('admin.categories.index', ['categories' => $categories]);
    }

    // R1010 (US56): new category, or subcategory if a parent is chosen
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Category::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:category,name'],
            'description' => ['nullable', 'string', 'max:1000'],
            'id_parent' => ['nullable', 'integer', Rule::exists('category', 'id')->whereNull('id_parent')],
        ]);

        Category::create($validated);

        return redirect()->route('admin.category.index')
            ->withSuccess('The category was created.');
    }

    // R1011 (US56): name, description or parent; only two levels, so a category
    // with subcategories cannot become a subcategory itself
    public function update(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        $bag = 'category' . $category->id;

        $validated = $request->validateWithBag($bag, [
            'name' => ['required', 'string', 'max:100', Rule::unique('category', 'name')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'id_parent' => [
                'nullable',
                'integer',
                Rule::notIn([$category->id]),
                Rule::exists('category', 'id')->whereNull('id_parent'),
            ],
        ]);

        if (($validated['id_parent'] ?? null) !== null && $category->children()->exists()) {
            return redirect()->route('admin.category.index')
                ->withErrors(['id_parent' => 'A category with subcategories cannot become a subcategory.'], $bag);
        }

        $category->update($validated);

        return redirect()->route('admin.category.index')
            ->withSuccess('The category was updated.');
    }

    // R1012 (US56): not possible while auctions use the category (foreign key);
    // its subcategories become top-level categories (ON DELETE SET NULL)
    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        try {
            $category->delete();
        } catch (QueryException $e) {
            if ($e->getCode() !== '23503') {
                throw $e;
            }

            return redirect()->route('admin.category.index')
                ->withErrors(['delete' => "The category \"{$category->name}\" still has auctions, so it cannot be deleted."]);
        }

        return redirect()->route('admin.category.index')
            ->withSuccess('The category was deleted.');
    }
}
