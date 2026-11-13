<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AdminPageController extends Controller
{
    public function login(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login', ['adminTitle' => 'Admin Login']);
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $credentials['role'] = 'admin';

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'));
        }

        return back()
            ->with('error', 'Invalid admin email or password.')
            ->withErrors(['email' => 'Invalid admin email or password.'])
            ->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->with('success', 'You have been logged out.');
    }

    public function dashboard(): View
    {
        $stats = [
            'products' => 0,
            'customers' => 0,
            'orders' => 0,
            'pending' => 0
        ];

        $recentOrders = collect();
        $dbAvailable = false;

        try {
            $stats['products'] = DB::table('Products')->count();
            $stats['customers'] = DB::table('Users')->where('role', 'customer')->count();
            $stats['orders'] = DB::table('Orders')->count();
            $stats['pending'] = DB::table('Orders')->where('status', 'Pending')->count();

            $recentOrders = DB::table('Orders')
                ->select('order_id', 'customer_name', 'total', 'status', 'order_date')
                ->orderByDesc('order_date')
                ->limit(5)
                ->get();

            $dbAvailable = true;
        } catch (Throwable $e) {
            // Database unavailable
        }

        return view('admin.dashboard', compact(
            'stats',
            'recentOrders',
            'dbAvailable'
        ) + ['adminTitle' => 'Dashboard']);
    }

 public function products(): View
{
    $products = DB::table('products')
        ->leftJoin('categories', 'products.category_id', '=', 'categories.category_id')
        ->select(
            'products.*',
            'categories.category_name'
        )
        ->orderByDesc('products.product_id')
        ->get();

    return view('admin.products', [
        'adminTitle' => 'Products',
        'products' => $products
    ]);
}

    public function addProduct(): View
{
    $categories = DB::table('categories')
        ->orderBy('category_name')
        ->get();

    return view('admin.add-product', [
        'adminTitle' => 'Add Product',
        'categories' => $categories
    ]);
}
public function storeProduct(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:150'],
        'category_id' => ['required', 'exists:categories,category_id'],
        'price' => ['required', 'numeric', 'min:0.01'],
        'description' => ['nullable', 'string'],
        'image' => ['nullable', 'image', 'max:2048'],
    ]);

    $imagePath = null;

    if ($request->hasFile('image')) {
        $imagePath = $request->file('image')
            ->store('products', 'public');
    }

    DB::table('products')->insert([
        'category_id' => $validated['category_id'],
        'name' => $validated['name'],
        'description' => $validated['description'] ?? null,
        'price' => $validated['price'],
        'image' => $imagePath,
    ]);

    return redirect()
        ->route('admin.products')
        ->with('success', 'Product added successfully!');
}

    public function editProduct(int $id): View
{
    $product = DB::table('products')
        ->where('product_id', $id)
        ->first();

    if (!$product) {
        abort(404);
    }

    $categories = DB::table('categories')
        ->orderBy('category_name')
        ->get();

    return view('admin.edit-product', [
        'adminTitle' => 'Edit Product',
        'product' => $product,
        'categories' => $categories
    ]);
}

public function updateProduct(Request $request, int $id): RedirectResponse
{
    $product = DB::table('products')
        ->where('product_id', $id)
        ->first();

    if (!$product) {
        abort(404);
    }

    $validated = $request->validate([
        'name' => ['required', 'string', 'max:150'],
        'category_id' => ['required', 'exists:categories,category_id'],
        'price' => ['required', 'numeric', 'min:0.01'],
        'description' => ['nullable', 'string'],
        'image' => ['nullable', 'image', 'max:2048'],
    ]);

    $imagePath = $product->image;

    if ($request->hasFile('image')) {
        $imagePath = $request->file('image')
            ->store('products', 'public');

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }
    }

    DB::table('products')
        ->where('product_id', $id)
        ->update([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'image' => $imagePath,
        ]);

    return redirect()
        ->route('admin.products')
        ->with('success', 'Product updated successfully!');
}

public function deleteProduct(int $id): RedirectResponse
{
    $product = DB::table('products')
        ->where('product_id', $id)
        ->first();

    if (!$product) {
        abort(404);
    }

    if ($product->image) {
        Storage::disk('public')->delete($product->image);
    }

    DB::table('products')
        ->where('product_id', $id)
        ->delete();

    return redirect()
        ->route('admin.products')
        ->with('success', 'Product deleted successfully!');
}



public function orders(): View
{
    $orders = DB::table('orders')
        ->orderByDesc('order_date')
        ->get();

    return view('admin.orders', [
        'adminTitle' => 'Orders',
        'orders' => $orders
    ]);
}

public function orderDetails(int $id): View
{
    $order = DB::table('orders')
        ->where('order_id', $id)
        ->first();

    if (!$order) {
        abort(404);
    }

    $orderItems = DB::table('order details as od')
        ->leftJoin('products as p', 'od.product_id', '=', 'p.product_id')
        ->where('od.order_id', $id)
        ->select(
            'od.product_id',
            'od.quantity',
            'od.unit_price',
            'od.subtotal',
            'p.name as product_name'
        )
        ->get();

    return view('admin.order-details', [
        'adminTitle' => 'Order Details',
        'order' => $order,
        'orderItems' => $orderItems
    ]);
}

public function updateOrderStatus(Request $request, int $id): RedirectResponse
{
    $validated = $request->validate([
        'status' => [
            'required',
            'in:Pending,Confirmed,Preparing,Delivered,Cancelled'
        ],
    ]);

    $updated = DB::table('orders')
        ->where('order_id', $id)
        ->update([
            'status' => $validated['status']
        ]);

    if (!$updated) {
        $orderExists = DB::table('orders')
            ->where('order_id', $id)
            ->exists();

        if (!$orderExists) {
            abort(404);
        }
    }

    return redirect()
        ->route('admin.orders')
        ->with('success', 'Order status updated successfully!');
}



    public function customers(): View
    {
        return view('admin.customers', ['adminTitle' => 'Customers']);
    }
}
