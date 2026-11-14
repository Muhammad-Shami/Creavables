<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductOrderRule;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PageController extends Controller
{
    private function page(string $view, string $title, array $data = []): View
    {
        return view($view, array_merge(['pageTitle' => $title], $data));
    }

    private function catalog(): array
    {
        return require app_path('Support/catalog.php');
    }

    /**
     * Check combined minimum quantities for dates and chocolates.
     * Minimums are calculated across all flavours in each category.
     */
    private function cartMinimumErrors(array $cart): array
    {
        if (empty($cart)) {
            return [];
        }

        $products = DB::table('products')
            ->whereIn('product_id', array_keys($cart))
            ->get(['product_id', 'category_id']);

        $categoryTotals = [];

        foreach ($products as $product) {
            $categoryId = (int) $product->category_id;

            $categoryTotals[$categoryId] =
                ($categoryTotals[$categoryId] ?? 0)
                + (int) ($cart[$product->product_id] ?? 0);
        }

        $minimums = ProductOrderRule::whereIn('category_id', [11, 12])
            ->pluck('minimum_quantity', 'category_id');

        $errors = [];

        $categoryNames = [
            11 => 'Chocolate-coated dates',
            12 => 'Chocolates',
        ];

        foreach ($categoryNames as $categoryId => $categoryName) {
            $quantity = $categoryTotals[$categoryId] ?? 0;

            // No minimum applies if the customer has not selected this category.
            if ($quantity === 0) {
                continue;
            }

            $minimum = (int) ($minimums[$categoryId] ?? 12);

            if ($quantity < $minimum) {
                $errors[] = "{$categoryName} require at least {$minimum} pieces in total. You currently have {$quantity}.";
            }
        }

        return $errors;
    }

    public function home(): View
    {
        return $this->page('pages.home', 'Home', [
            'catalog' => $this->catalog(),
            'featuredProducts' => Product::with('category')->orderBy('product_id')->limit(3)->get(),
        ]);
    }

    public function about(): View
    {
        return $this->page('pages.about', 'About Us');
    }

    public function shop(): View
    {
        $products = Product::with('category')
            ->orderByDesc('created_at')
            ->get();

        $categories = Category::orderBy('category_id')->get();

        return $this->page('pages.shop', 'Shop', [
            'products' => $products,
            'categories' => $categories
        ]);
    }

    public function productDetails(?int $id = null): View|RedirectResponse
    {
        if ($id === null) {
            return $this->shop();
        }

        $product = Product::with([
            'category',
            'options' => function ($query) {
                $query->where('is_available', true);
            }
        ])->findOrFail($id);

        $minimumQuantity = ProductOrderRule::where(
            'category_id',
            $product->category_id
        )->value('minimum_quantity');

        return $this->page('pages.product-details', 'Product Details', [
            'product' => $product,
            'minimumQuantity' => $minimumQuantity
        ]);
    }

    public function cart(Request $request): View
    {
        $cart = $request->session()->get('cart', []);
        $products = collect();

        if (!empty($cart)) {
            $products = DB::table('products')
                ->whereIn('product_id', array_keys($cart))
                ->get()
                ->map(function ($product) use ($cart) {
                    $product->quantity = $cart[$product->product_id];
                    $product->subtotal = $product->price * $product->quantity;
                    return $product;
                });
        }

        return $this->page('pages.cart', 'Shopping Cart', [
            'products' => $products,
            'total' => $products->sum('subtotal'),
        ]);
    }

    public function addToCart(Request $request, int $id): RedirectResponse
    {
        $product = DB::table('products')
            ->where('product_id', $id)
            ->first();

        if (!$product) {
            abort(404);
        }

        // Dates and chocolates can be added one flavour at a time.
        // Other categories keep their existing minimum quantity.
        $minimumQuantity = in_array((int) $product->category_id, [11, 12], true)
            ? 1
            : (ProductOrderRule::where(
                'category_id',
                $product->category_id
            )->value('minimum_quantity') ?: 1);

        $validated = $request->validate([
            'quantity' => [
                'required',
                'integer',
                'min:' . $minimumQuantity,
                'max:99',
            ],
        ]);

        $cart = $request->session()->get('cart', []);

        $newQuantity = ($cart[$id] ?? 0) + $validated['quantity'];

        if ($newQuantity > 99) {
            return redirect()->route('cart')
                ->with('error', 'Maximum quantity per flavour is 99.');
        }

        $cart[$id] = $newQuantity;

        $request->session()->put('cart', $cart);

        return redirect()->route('cart')
            ->with('success', 'Product added to your cart successfully!');
    }

    public function updateCart(Request $request, int $id): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1|max:99',
        ]);

        $cart = $request->session()->get('cart', []);

        if (!isset($cart[$id])) {
            return redirect()->route('cart')
                ->with('error', 'Product not found in your cart.');
        }

        $cart[$id] = $validated['quantity'];
        $request->session()->put('cart', $cart);

        if ($request->expectsJson()) {
            $products = DB::table('products')
                ->whereIn('product_id', array_keys($cart))
                ->get(['product_id', 'price']);

            $total = $products->sum(fn ($product) => (float) $product->price * (int) $cart[$product->product_id]);
            $unitPrice = (float) DB::table('products')->where('product_id', $id)->value('price');

            return response()->json([
                'quantity' => (int) $validated['quantity'],
                'subtotal' => $unitPrice * (int) $validated['quantity'],
                'total' => $total,
                'cart_count' => array_sum($cart),
            ]);
        }

        return redirect()->route('cart')
            ->with('success', 'Cart quantity updated successfully!');
    }

    public function removeFromCart(int $id): RedirectResponse
    {
        $cart = session()->get('cart', []);

        if (!isset($cart[$id])) {
            return redirect()->route('cart')
                ->with('error', 'Product not found in your cart.');
        }

        unset($cart[$id]);
        session()->put('cart', $cart);

        return redirect()->route('cart')
            ->with('success', 'Product removed from your cart!');
    }

    public function checkout(Request $request): View|RedirectResponse
    {
        $cart = $request->session()->get('cart', []);

        if (empty($cart)) {
            return redirect()->route('shop')
                ->with('error', 'Your cart is empty. Please add products first.');
        }

        $products = DB::table('products')
            ->whereIn('product_id', array_keys($cart))
            ->get()
            ->map(function ($product) use ($cart) {
                $product->quantity = $cart[$product->product_id];
                $product->subtotal = $product->price * $product->quantity;
                return $product;
            });

        if ($products->isEmpty()) {
            return redirect()->route('shop')
                ->with('error', 'Your cart is empty. Please add products first.');
        }

        // Check combined minimum quantities before showing checkout.
        $minimumErrors = $this->cartMinimumErrors($cart);

        if (!empty($minimumErrors)) {
            return redirect()->route('cart')
                ->with('error', implode(' ', $minimumErrors));
        }

        return $this->page('pages.checkout', 'Checkout', [
            'products' => $products,
            'total' => $products->sum('subtotal'),
        ]);
    }

    public function placeOrder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:120',
            'phone' => 'required|string|max:30',
            'address' => 'required|string',
            'city' => 'nullable|string|max:100',
            'instructions' => 'nullable|string',
            'payment_method' => 'required|in:Cash on Delivery',
            'quantities' => 'sometimes|array',
            'quantities.*' => 'required|integer|min:1|max:99',
        ]);

        $cart = $request->session()->get('cart', []);

        if (empty($cart)) {
            return redirect()->route('shop')
                ->with('error', 'Your cart is empty. Please add products first.');
        }

        foreach ($validated['quantities'] ?? [] as $productId => $quantity) {
            if (!array_key_exists($productId, $cart)) {
                return redirect()->route('cart')
                    ->with('error', 'Your order changed. Please review your cart and try again.');
            }

            $cart[$productId] = (int) $quantity;
        }

        $request->session()->put('cart', $cart);

        $products = DB::table('products')
            ->whereIn('product_id', array_keys($cart))
            ->get();

        if ($products->isEmpty() || $products->count() !== count($cart)) {
            return redirect()->route('cart')
                ->with('error', 'Some products are no longer available. Please review your cart.');
        }

        foreach ($products as $product) {
            if (!isset($cart[$product->product_id]) || (int) $cart[$product->product_id] < 1) {
                return redirect()->route('cart')
                    ->with('error', 'Invalid product quantity in your cart.');
            }
        }

        // Final protection: check combined minimums before saving the order.
        $minimumErrors = $this->cartMinimumErrors($cart);

        if (!empty($minimumErrors)) {
            return redirect()->route('cart')
                ->with('error', implode(' ', $minimumErrors));
        }

        $total = 0;

        foreach ($products as $product) {
            $total += (float) $product->price * (int) $cart[$product->product_id];
        }

        $orderId = DB::transaction(function () use ($validated, $products, $cart, $total) {
            $orderId = DB::table('orders')->insertGetId([
                'user_id' => Auth::id(),
                'customer_name' => $validated['customer_name'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'city' => $validated['city'] ?? null,
                'instructions' => $validated['instructions'] ?? null,
                'total' => $total,
                'payment_method' => $validated['payment_method'],
                'status' => 'Pending',
            ], 'order_id');

            foreach ($products as $product) {
                $quantity = (int) $cart[$product->product_id];
                $unitPrice = (float) $product->price;

                DB::table('order_details')->insert([
                    'order_id' => $orderId,
                    'product_id' => $product->product_id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $unitPrice * $quantity,
                ]);
            }

            return $orderId;
        });

        $request->session()->forget('cart');
        $request->session()->put('last_order_id', $orderId);

        return redirect()->route('order-confirmation')
            ->with('success', 'Your order has been placed successfully!')
            ->with('order_id', $orderId);
    }

    public function login(): View
    {
        return $this->page('pages.login', 'Login');
    }

    public function authenticateCustomer(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($credentials + ['role' => 'customer'])) {
            $request->session()->regenerate();

            return redirect()->route('home')
                ->with('success', 'Welcome back! You are now logged in.');
        }

        return back()->withErrors([
            'email' => 'The provided email or password is incorrect.',
        ])->onlyInput('email');
    }

    public function register(): View
    {
        return $this->page('pages.register', 'Register');
    }

    public function storeRegistration(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:150|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = \App\Models\User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role' => 'customer',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')
            ->with('success', 'Your account has been created successfully!');
    }

    public function contact(): View
    {
        return $this->page('pages.contact', 'Contact Us');
    }

    public function sendContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:150',
            'subject' => 'required|string|max:180',
            'message' => 'required|string',
        ]);

        ContactMessage::create($validated + ['created_at' => now()]);

        return redirect()->route('contact')
            ->with('success', 'Your message has been sent successfully!');
    }

    public function confirmation(Request $request): View
    {
        $orderId = $request->session()->get('last_order_id')
            ?? $request->session()->get('order_id');
        $order = $orderId
            ? DB::table('orders')->where('order_id', $orderId)->first()
            : null;
        $orderItems = collect();

        if ($order) {
            $orderItems = DB::table('order_details as od')
                ->leftJoin('products as p', 'od.product_id', '=', 'p.product_id')
                ->where('od.order_id', $order->order_id)
                ->select(
                    'od.product_id',
                    'od.quantity',
                    'od.unit_price',
                    'od.subtotal',
                    'p.name as product_name',
                    'p.image as product_image'
                )
                ->get();
        }

        return $this->page('pages.order-confirmation', 'Order Confirmation', [
            'order' => $order,
            'orderItems' => $orderItems,
        ]);
    }

    public function account(): View
    {
        $user = Auth::user();

        $orderCount = DB::table('orders')
            ->where('user_id', $user->user_id)
            ->count();

        return $this->page('pages.my-account', 'My Account', [
            'user' => $user,
            'orderCount' => $orderCount,
        ]);
    }

    public function orders(): View
    {
        $user = Auth::user();

        $orders = DB::table('orders')
            ->where('user_id', Auth::id())
            ->select('orders.*')
            ->selectSub(function ($query) {
                $query->from('order_details')
                    ->selectRaw('COALESCE(SUM(quantity), 0)')
                    ->whereColumn('order_details.order_id', 'orders.order_id');
            }, 'items_count')
            ->orderByDesc('order_date')
            ->get();

        return $this->page('pages.my-orders', 'My Orders', [
            'user' => $user,
            'orders' => $orders,
        ]);
    }

    public function orderDetails(int $id): View
    {
        $order = DB::table('orders')
            ->where('order_id', $id)
            ->where('user_id', Auth::id())
            ->first();

        if (!$order) {
            abort(404);
        }

        $orderItems = DB::table('order_details as od')
            ->leftJoin('products as p', 'od.product_id', '=', 'p.product_id')
            ->where('od.order_id', $id)
            ->select(
                'od.product_id',
                'od.quantity',
                'od.unit_price',
                'od.subtotal',
                'p.name as product_name',
                'p.image as product_image'
            )
            ->get();

        return $this->page('pages.order-details', 'Order Details', [
            'order' => $order,
            'orderItems' => $orderItems,
        ]);
    }

    public function logoutCustomer(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'You have been logged out successfully.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:30',
        ]);

        Auth::user()->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
        ]);

        return redirect()->route('my-account')
            ->with('success', 'Your profile has been updated successfully!');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => 'required|current_password',
            'new_password' => 'required|string|min:8|confirmed',
        ], [
            'current_password.current_password' => 'Your current password is incorrect.',
            'new_password.confirmed' => 'New password confirmation does not match.',
        ]);

        Auth::user()->update([
            'password' => $validated['new_password'],
        ]);

        return redirect()->route('my-account')
            ->with('success', 'Your password has been changed successfully!');
    }
}
