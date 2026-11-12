<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Models\Category;
use Throwable;

class AdminCategoryController extends Controller {
    public function index(): View {
        $categories = collect();
        try {
            $categories = Category::withCount('products')->orderBy('category_name')->get();
        } catch (Throwable $e) {}

        return view('admin.categories.index', [
            'adminTitle' => 'Category Management',
            'categories' => $categories
        ]);
    }

    public function store(Request $request): RedirectResponse {
        $validated = $request->validate([
            'category_name' => 'required|string|max:100|unique:Categories,category_name',
        ]);

        Category::create([
            'category_name' => trim($validated['category_name'])
        ]);

        return redirect()->route('admin.categories.index')
            ->with('success', "Category '{$validated['category_name']}' was created successfully.");
    }

    public function update(Request $request, $id): RedirectResponse {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'category_name' => 'required|string|max:100|unique:Categories,category_name,' . $id . ',category_id',
        ]);

        $oldName = $category->category_name;
        $category->update([
            'category_name' => trim($validated['category_name'])
        ]);

        return redirect()->route('admin.categories.index')
            ->with('success', "Category '{$oldName}' was renamed to '{$category->category_name}' successfully.");
    }

    public function destroy($id): RedirectResponse {
        $category = Category::withCount('products')->findOrFail($id);
        $name = $category->category_name;

        if ($category->products_count > 0) {
            return redirect()->route('admin.categories.index')
                ->with('error', "Cannot delete '{$name}' because it currently contains {$category->products_count} " . \Illuminate\Support\Str::plural('product', $category->products_count) . ". Reassign or delete those products first.");
        }

        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', "Category '{$name}' was deleted successfully.");
    }
}
