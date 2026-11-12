<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\ContactMessage;
use App\Models\Cart;
use Throwable;

class PageController extends Controller {
    private function page(string $view, string $title, array $data = []): View {
        return view($view, array_merge(['pageTitle' => $title], $data));
    }

    private function catalog(): array {
        return require app_path('Support/catalog.php');
    }

    public function home(): View {
        $dbProducts = collect();
        $dbCategories = collect();
        try {
            $dbProducts = Product::with('category')->latest('product_id')->take(6)->get();
            $dbCategories = Category::withCount('products')->get();
        } catch (Throwable $e) {}

        return $this->page('pages.home', 'Home', [
            'catalog' => $this->catalog(),
            'dbProducts' => $dbProducts,
            'dbCategories' => $dbCategories
        ]);
    }

    public function about(): View {
        return $this->page('pages.about', 'About Us');
    }

    public function shop(Request $request): View {
        $categoryName = $request->query('category');
        $search = $request->query('search');

        $dbProducts = collect();
        $dbCategories = collect();

        try {
            $productsQuery = Product::with('category');
            if (!empty($categoryName)) {
                $productsQuery->whereHas('category', function ($q) use ($categoryName) {
                    $q->where('category_name', $categoryName);
                });
            }
            if (!empty($search)) {
                $productsQuery->where('name', 'like', "%{$search}%");
            }

            $dbProducts = $productsQuery->orderBy('name')->get();
            $dbCategories = Category::orderBy('category_name')->get();
        } catch (Throwable $e) {}

        return $this->page('pages.shop', 'Shop', [
            'catalog' => $this->catalog(),
            'dbProducts' => $dbProducts,
            'dbCategories' => $dbCategories,
            'selectedCategory' => $categoryName
        ]);
    }

    public function productDetails(Request $request): View {
        $productId = $request->query('id');
        $product = null;

        try {
            if ($productId) {
                $product = Product::with('category')->find($productId);
            }
            if (!$product) {
                $product = Product::with('category')->first();
            }
        } catch (Throwable $e) {}

        return $this->page('pages.product-details', 'Product Details', ['product' => $product]);
    }

    public function cart(): View {
        $cartItems = collect();
        try {
            if (auth()->check()) {
                $cartItems = Cart::where('user_id', auth()->id())
                    ->join('Products', 'Cart.product_id', '=', 'Products.product_id')
                    ->select('Cart.*', 'Products.name', 'Products.price', 'Products.image')
                    ->get();
            }
        } catch (Throwable $e) {}

        return $this->page('pages.cart', 'Shopping Cart', ['cartItems' => $cartItems]);
    }

    public function checkout(): View {
        $checkoutItems = [];
        $subtotal = 0;

        try {
            if (auth()->check()) {
                $cartRecords = Cart::where('user_id', auth()->id())->get();
                foreach ($cartRecords as $cr) {
                    $p = Product::find($cr->product_id);
                    if ($p) {
                        $itemSubtotal = (float)$p->price * $cr->quantity;
                        $subtotal += $itemSubtotal;
                        $checkoutItems[] = [
                            'product_id' => $p->product_id,
                            'name' => $p->name,
                            'price' => (float)$p->price,
                            'quantity' => $cr->quantity,
                            'subtotal' => $itemSubtotal,
                            'image' => $p->image,
                        ];
                    }
                }
            }

            if (empty($checkoutItems)) {
                $sampleProduct = Product::first();
                if ($sampleProduct) {
                    $subtotal = (float)$sampleProduct->price;
                    $checkoutItems[] = [
                        'product_id' => $sampleProduct->product_id,
                        'name' => $sampleProduct->name,
                        'price' => (float)$sampleProduct->price,
                        'quantity' => 1,
                        'subtotal' => (float)$sampleProduct->price,
                        'image' => $sampleProduct->image,
                    ];
                } else {
                    $subtotal = 1800.00;
                }
            }
        } catch (Throwable $e) {
            $subtotal = 1800.00;
        }

        return $this->page('pages.checkout', 'Checkout', [
            'checkoutItems' => $checkoutItems,
            'subtotal' => $subtotal
        ]);
    }

    public function processCheckout(Request $request): RedirectResponse {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:120',
            'email' => 'required|email|max:150',
            'phone' => 'required|string|max:30',
            'address' => 'required|string',
            'city' => 'required|string|max:100',
            'instructions' => 'nullable|string|max:500',
            'payment_method' => 'nullable|string|max:40',
        ]);

        $items = [];
        $total = 0;

        if (auth()->check()) {
            $cartRecords = Cart::where('user_id', auth()->id())->get();
            foreach ($cartRecords as $cr) {
                $p = Product::find($cr->product_id);
                if ($p) {
                    $subtotal = (float)$p->price * $cr->quantity;
                    $total += $subtotal;
                    $items[] = [
                        'product_id' => $p->product_id,
                        'quantity' => $cr->quantity,
                        'unit_price' => (float)$p->price,
                        'subtotal' => $subtotal,
                    ];
                }
            }
        }

        if (empty($items)) {
            $fallbackProduct = Product::first();
            if ($fallbackProduct) {
                $total = (float)$fallbackProduct->price;
                $items[] = [
                    'product_id' => $fallbackProduct->product_id,
                    'quantity' => 1,
                    'unit_price' => (float)$fallbackProduct->price,
                    'subtotal' => (float)$fallbackProduct->price,
                ];
            } else {
                $total = 1800.00;
            }
        }

        DB::beginTransaction();
        try {
            $order = Order::create([
                'user_id' => auth()->id() ?? null,
                'customer_name' => $validated['customer_name'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'city' => $validated['city'],
                'instructions' => $validated['instructions'] ?? null,
                'total' => $total,
                'payment_method' => $validated['payment_method'] ?? 'Cash on Delivery',
                'status' => 'Pending',
                'order_date' => now(),
            ]);

            foreach ($items as $item) {
                OrderDetail::create([
                    'order_id' => $order->order_id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            if (auth()->check()) {
                Cart::where('user_id', auth()->id())->delete();
            }

            DB::commit();

            session(['placed_order_id' => $order->order_id]);

            return redirect()->route('order-confirmation', ['order_id' => $order->order_id])
                ->with('success', 'Thank you! Your order has been placed successfully.');
        } catch (Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Unable to place order: ' . $e->getMessage());
        }
    }

    public function login(): View {
        return $this->page('pages.login', 'Login');
    }

    public function register(): View {
        return $this->page('pages.register', 'Register');
    }

    public function contact(): View {
        return $this->page('pages.contact', 'Contact Us');
    }

    public function submitContact(Request $request): RedirectResponse {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:150',
            'phone' => 'nullable|string|max:30',
            'subject' => 'required|string|max:180',
            'message' => 'required|string|max:2000',
        ]);

        ContactMessage::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'is_read' => false,
            'created_at' => now(),
        ]);

        return redirect()->route('contact')
            ->with('success', 'Thank you! Your message has been received. Our team will review it in our management dashboard.');
    }

    public function confirmation(Request $request): View {
        $orderId = $request->query('order_id') ?? session('placed_order_id');
        $order = null;
        $errorMessage = null;

        try {
            if ($orderId) {
                $order = Order::with(['details.product.category'])->find($orderId);

                if (!$order) {
                    $errorMessage = "We could not find an order with ID #{$orderId}. Please verify the number.";
                } elseif (auth()->check() && $order->user_id && $order->user_id !== auth()->id() && (!method_exists(auth()->user(), 'isAdmin') || !auth()->user()->isAdmin())) {
                    $order = null;
                    $errorMessage = "You are not authorized to view this order.";
                }
            } elseif (auth()->check()) {
                $order = Order::with(['details.product.category'])
                    ->where('user_id', auth()->id())
                    ->orderByDesc('order_date')
                    ->first();
            }
        } catch (Throwable $e) {
            $errorMessage = "Database not currently available.";
        }

        return $this->page('pages.order-confirmation', 'Order Confirmation', [
            'order' => $order,
            'errorMessage' => $errorMessage
        ]);
    }

    public function account(): View {
        $user = auth()->user();
        $recentOrders = collect();
        if ($user) {
            try {
                $recentOrders = Order::where('user_id', $user->user_id)
                    ->orderByDesc('order_date')
                    ->take(5)
                    ->get();
            } catch (Throwable $e) {}
        }
        return $this->page('pages.my-account', 'My Account', [
            'user' => $user,
            'recentOrders' => $recentOrders
        ]);
    }

    public function orders(): View {
        $orders = collect();
        try {
            if (auth()->check()) {
                $orders = Order::with('details.product')
                    ->where('user_id', auth()->id())
                    ->orderByDesc('order_date')
                    ->get();
            } else {
                $orders = Order::with('details.product')
                    ->orderByDesc('order_date')
                    ->take(5)
                    ->get();
            }
        } catch (Throwable $e) {}

        return $this->page('pages.my-orders', 'My Orders', ['orders' => $orders]);
    }
}
