<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Str;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\Product;
use App\Models\Category;
use Throwable;

class AdminProductController extends Controller {
    public function index(Request $request): View {
        $search = $request->query('search');
        $categoryId = $request->query('category_id');

        $products = new LengthAwarePaginator([], 0, 10);
        $categories = collect();

        try {
            $query = Product::with('category')->latest('product_id');

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            if (!empty($categoryId)) {
                $query->where('category_id', $categoryId);
            }

            $products = $query->paginate(10)->withQueryString();
            $categories = Category::orderBy('category_name')->get();
        } catch (Throwable $e) {}

        return view('admin.products', [
            'adminTitle' => 'Product Catalogue',
            'products' => $products,
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => $categoryId
        ]);
    }

    public function create(): View {
        $categories = collect();
        try {
            $categories = Category::orderBy('category_name')->get();
        } catch (Throwable $e) {}

        return view('admin.add-product', [
            'adminTitle' => 'Add New Product',
            'categories' => $categories
        ]);
    }

    public function store(Request $request): RedirectResponse {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'category_id' => 'required|integer|exists:Categories,category_id',
            'price' => 'required|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:3072',
            'image_url' => 'nullable|url|max:255',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = 'product_' . time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('assets/images/products');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $filename);
            $imagePath = asset('assets/images/products/' . $filename);
        } elseif (!empty($validated['image_url'])) {
            $imagePath = $validated['image_url'];
        } else {
            $imagePath = 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=700&q=85';
        }

        Product::create([
            'name' => $validated['name'],
            'category_id' => $validated['category_id'],
            'price' => $validated['price'],
            'stock' => $validated['stock'] ?? 50,
            'description' => $validated['description'] ?? null,
            'image' => $imagePath,
            'created_at' => now(),
        ]);

        return redirect()->route('admin.products')
            ->with('success', "Product '{$validated['name']}' was added successfully to the catalogue.");
    }

    public function edit(Request $request, $id = null): View {
        $productId = $id ?? $request->query('id');
        $product = null;
        $categories = collect();

        try {
            if ($productId) {
                $product = Product::find($productId);
            }
            if (!$product) {
                $product = Product::first();
            }
            $categories = Category::orderBy('category_name')->get();
        } catch (Throwable $e) {}

        return view('admin.edit-product', [
            'adminTitle' => 'Edit Product',
            'product' => $product,
            'categories' => $categories
        ]);
    }

    public function update(Request $request, $id): RedirectResponse {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'category_id' => 'required|integer|exists:Categories,category_id',
            'price' => 'required|numeric|min:0',
            'stock' => 'nullable|integer|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:3072',
            'image_url' => 'nullable|url|max:255',
        ]);

        $imagePath = $product->image;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = 'product_' . time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('assets/images/products');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $filename);
            $imagePath = asset('assets/images/products/' . $filename);
        } elseif (!empty($validated['image_url'])) {
            $imagePath = $validated['image_url'];
        }

        $product->update([
            'name' => $validated['name'],
            'category_id' => $validated['category_id'],
            'price' => $validated['price'],
            'stock' => $validated['stock'] ?? $product->stock,
            'description' => $validated['description'] ?? null,
            'image' => $imagePath,
        ]);

        return redirect()->route('admin.products')
            ->with('success', "Product '{$product->name}' was updated successfully.");
    }

    public function destroy($id): RedirectResponse {
        $product = Product::findOrFail($id);
        $name = $product->name;

        if ($product->orderDetails()->count() > 0) {
            return redirect()->route('admin.products')
                ->with('error', "Cannot delete '{$name}' because it is part of existing customer orders. You may update its stock to 0 instead.");
        }

        $product->delete();

        return redirect()->route('admin.products')
            ->with('success', "Product '{$name}' was removed from the catalogue.");
    }
}
