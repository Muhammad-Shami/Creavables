<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use App\Models\DietaryTag;
use App\Models\Order;
use App\Models\OrderStatusUpdate;
use App\Models\Product;
use App\Services\EmailNotifications;
use App\Services\WhatsAppService;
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
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required'],
        ]);

        $credentials['role'] = 'admin';
        $key = 'admin-login|' . Str::lower(trim($credentials['email'])) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->with('error', 'Too many login attempts. Please try again in ' . RateLimiter::availableIn($key) . ' seconds.')->onlyInput('email');
        }

        if (Auth::attempt($credentials)) {
            RateLimiter::clear($key);
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'));
        }

        RateLimiter::hit($key, 60);

        return back()
            ->with('error', 'Invalid admin email or password.')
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
            'pending' => 0,
            'categories' => 0,
            'completed' => 0,
            'unread_messages' => 0,
            'custom_cake_requests' => 0,
            'new_cake_requests' => 0,
            'delivered_value' => 0,
        ];

        $statusCounts = array_fill_keys(Order::STATUSES, 0);

        $recentOrders = collect();
        $recentMessages = collect();
        $recentCakeRequests = collect();
        $dbAvailable = false;

        try {
            $stats['products'] = DB::table('products')->count();
            $stats['customers'] = DB::table('users')
                ->where('role', 'customer')
                ->count();
            $stats['orders'] = DB::table('orders')->count();
            $stats['pending'] = DB::table('orders')
                ->where('status', 'Pending')
                ->count();
            $stats['categories'] = DB::table('categories')->count();
            $stats['completed'] = DB::table('orders')
                ->where('status', 'Delivered')
                ->count();
            $stats['unread_messages'] = DB::table('contact_messages')
                ->where('is_read', false)
                ->count();

            $stats['delivered_value'] = (float) DB::table('orders')
                ->where('status', 'Delivered')
                ->sum('total');

            $actualStatuses = DB::table('orders')
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')
                ->get();

            foreach ($actualStatuses as $item) {
                if (array_key_exists($item->status, $statusCounts)) {
                    $statusCounts[$item->status] = (int) $item->total;
                }
            }

            $recentOrders = DB::table('orders')
                ->select(
                    'order_id',
                    'customer_name',
                    'phone',
                    'total',
                    'status',
                    'order_date'
                )
                ->orderByDesc('order_date')
                ->limit(5)
                ->get();

            $recentMessages = DB::table('contact_messages')
                ->select(
                    'message_id',
                    'name',
                    'email',
                    'subject',
                    'is_read',
                    'created_at'
                )
                ->orderByDesc('created_at')
                ->limit(5)
                ->get();

            // Custom cake request dashboard data
            $stats['custom_cake_requests'] = DB::table('custom_cake_requests')->count();

            $stats['new_cake_requests'] = DB::table('custom_cake_requests')
                ->where('status', 'New')
                ->count();

            $recentCakeRequests = DB::table('custom_cake_requests')
                ->leftJoin('orders', 'custom_cake_requests.order_id', '=', 'orders.order_id')
                ->select(
                    'custom_cake_requests.request_id',
                    'custom_cake_requests.customer_name',
                    'custom_cake_requests.phone',
                    'custom_cake_requests.flavour',
                    'custom_cake_requests.size',
                    'custom_cake_requests.status',
                    'custom_cake_requests.created_at',
                    'orders.status as order_status'
                )
                ->orderByDesc('custom_cake_requests.created_at')
                ->limit(5)
                ->get();

            $dbAvailable = true;
        } catch (Throwable $e) {
            // Keep the dashboard available if a database query fails.
        }

        return view('admin.dashboard', compact(
            'stats',
            'statusCounts',
            'recentOrders',
            'recentMessages',
            'recentCakeRequests',
            'dbAvailable'
        ) + ['adminTitle' => 'Dashboard']);
    }
    // Price: a positive amount with at most 2 decimals (no letters, signs or exponents).
    public static function priceRules(): array
    {
        return ['bail', 'required', 'regex:/^\d{1,7}(\.\d{1,2})?$/', 'numeric', 'gt:0', 'max:9999999'];
    }

    // Stock: a whole number. New products need at least 1; existing ones may be sold down to 0.
    public static function stockRules(int $minimum): array
    {
        return ['bail', 'required', 'regex:/^\d{1,6}$/', 'integer', 'min:' . $minimum, 'max:999999'];
    }

    private static function productMessages(int $minimumStock): array
    {
        return [
            'price.regex' => 'Enter the price as a number, like 1500 or 1499.50 (no letters, signs or symbols).',
            'price.numeric' => 'Enter the price as a number, like 1500 or 1499.50.',
            'price.gt' => 'The price must be greater than 0.',
            'price.max' => 'The price cannot be more than Rs. 9,999,999.',
            'stock.regex' => $minimumStock > 0
                ? 'Enter the stock as a whole number of at least 1 (no decimals, letters or minus sign).'
                : 'Enter the stock as a whole number, 0 or more (no decimals, letters or minus sign).',
            'stock.integer' => 'The stock must be a whole number.',
            'stock.min' => $minimumStock > 0
                ? 'A new product must have at least 1 item in stock.'
                : 'The stock cannot be negative.',
            'stock.max' => 'The stock cannot be more than 999,999.',
        ];
    }

    public function products(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id');

        $query = DB::table('products')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.category_id')
            ->select('products.*', 'categories.category_name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('products.name', 'like', "%{$search}%")
                    ->orWhere('products.description', 'like', "%{$search}%");
            });
        }

        if ($categoryId !== null && $categoryId !== '') {
            $query->where('products.category_id', $categoryId);
        }

        $products = $query
            ->orderByDesc('products.product_id')
            ->paginate(10)
            ->withQueryString();

        $categories = DB::table('categories')
            ->orderBy('category_name')
            ->get();

        return view('admin.products', [
            'adminTitle' => 'Products',
            'products' => $products,
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => $categoryId,
        ]);
    }
public function addProduct(): View
    {
        $categories = DB::table('categories')
            ->orderBy('category_name')
            ->get();

        return view('admin.add-product', [
            'adminTitle' => 'Add Product',
            'categories' => $categories,
            'dietaryTags' => DietaryTag::orderBy('tag_name')->get(),
        ]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category_id' => [
                'required',
                'exists:categories,category_id'
            ],
            'price' => self::priceRules(),
            'stock' => self::stockRules(1),
            'availability_status' => ['required', 'in:available,coming_soon'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
            'allergen_info' => ['nullable', 'string', 'max:1000'],
            'pairs_well' => ['nullable', 'boolean'],
            'dietary_tags' => ['nullable', 'array'],
            'dietary_tags.*' => ['integer', 'exists:dietary_tags,tag_id'],
        ], self::productMessages(1));

        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')
                ->store('products', 'public');
        }

        $productId = DB::table('products')->insertGetId([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'availability_status' => $validated['availability_status'],
            'image' => $imagePath,
            'allergen_info' => $validated['allergen_info'] ?? null,
            'pairs_well' => (bool) ($validated['pairs_well'] ?? false),
        ], 'product_id');

        Product::find($productId)->dietaryTags()->sync($validated['dietary_tags'] ?? []);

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
            'categories' => $categories,
            'dietaryTags' => DietaryTag::orderBy('tag_name')->get(),
            'selectedTagIds' => DB::table('dietary_tag_product')->where('product_id', $id)->pluck('tag_id')->all(),
        ]);
    }

    public function updateProduct(Request $request, int $id, EmailNotifications $emails): RedirectResponse
    {
        $product = DB::table('products')
            ->where('product_id', $id)
            ->first();

        if (!$product) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category_id' => [
                'required',
                'exists:categories,category_id'
            ],
            'price' => self::priceRules(),
            'stock' => self::stockRules(0),
            'availability_status' => ['required', 'in:available,coming_soon'],

            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
            'allergen_info' => ['nullable', 'string', 'max:1000'],
            'pairs_well' => ['nullable', 'boolean'],
            'dietary_tags' => ['nullable', 'array'],
            'dietary_tags.*' => ['integer', 'exists:dietary_tags,tag_id'],
        ], self::productMessages(0));

        $imagePath = $product->image;

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')
                ->store('products', 'public');
        }

        DB::table('products')
            ->where('product_id', $id)
            ->update([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'price' => $validated['price'],
                'stock' => $validated['stock'],
                'availability_status' => $validated['availability_status'],
                'image' => $imagePath,
                'allergen_info' => $validated['allergen_info'] ?? null,
                'pairs_well' => (bool) ($validated['pairs_well'] ?? false),
            ]);

        Product::find($id)->dietaryTags()->sync($validated['dietary_tags'] ?? []);

        if ($request->hasFile('image') && $product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $emails->checkLowStock([$id => (int) $product->stock]);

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

        if (DB::table('order_details')->where('product_id', $id)->exists()) {
            return redirect()->route('admin.products')
                ->with('error', 'This product is used by an existing order and cannot be deleted.');
        }

        DB::table('products')
            ->where('product_id', $id)
            ->delete();

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        return redirect()
            ->route('admin.products')
            ->with('success', 'Product deleted successfully!');
    }

    public function orders(): View
    {
        $orders = DB::table('orders')
            ->leftJoin(
                'custom_cake_requests',
                'custom_cake_requests.order_id',
                '=',
                'orders.order_id'
            )
            ->select(
                'orders.*',
                'custom_cake_requests.request_id as custom_cake_request_id'
            )
            ->orderByDesc('orders.order_date')
            ->get();

        return view('admin.orders', [
            'adminTitle' => 'Orders',
            'orders' => $orders
        ]);
    }

    public function orderDetails(int $id): View
    {
        $order = DB::table('orders')
            ->leftJoin(
                'custom_cake_requests',
                'custom_cake_requests.order_id',
                '=',
                'orders.order_id'
            )
            ->select(
                'orders.*',
                'custom_cake_requests.request_id as custom_cake_request_id'
            )
            ->where('orders.order_id', $id)
            ->first();

        if (!$order) {
            abort(404);
        }

        $orderItems = DB::table('order_details as od')
            ->leftJoin(
                'products as p',
                'od.product_id',
                '=',
                'p.product_id'
            )
            ->where('od.order_id', $id)
            ->select(
                'od.product_id',
                'od.quantity',
                'od.option_name',
                'od.custom_details',
                'od.unit_price',
                'od.subtotal',
                'p.name as product_name'
            )
            ->get();

        return view('admin.order-details', [
            'adminTitle' => 'Order Details',
            'order' => $order,
            'orderItems' => $orderItems,
            'statusUpdates' => OrderStatusUpdate::where('order_id', $id)->orderBy('update_id')->get(),
            'whatsAppConfigured' => app(WhatsAppService::class)->isConfigured(),
        ]);
    }

    public function updateOrderStatus(
        Request $request,
        int $id,
        WhatsAppService $whatsApp,
        EmailNotifications $emails
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => [
                'required',
                'in:' . implode(',', Order::STATUSES)
            ],
        ]);

        try {
            $statusChanged = DB::transaction(function () use ($id, $validated) {
                $order = DB::table('orders')->where('order_id', $id)->lockForUpdate()->first();
                if (!$order) {
                    abort(404);
                }

                if ($order->status === $validated['status']) {
                    return false;
                }

                if ($order->status === 'Cancelled' && $validated['status'] !== 'Cancelled') {
                    throw new \DomainException('Cancelled orders cannot be reopened. Please create a new order instead.');
                }

                // Delivered is final: no going back to an earlier status or cancelling.
                if ($order->status === 'Delivered') {
                    throw new \DomainException('This order has been delivered. Its status is final and cannot be changed.');
                }

                // Custom cake orders cannot move forward until their advance has been paid.
                if ($order->advance_amount !== null && !$order->advance_paid_at && $validated['status'] !== 'Cancelled') {
                    throw new \DomainException('This custom cake order cannot be confirmed until the ' . Order::ADVANCE_PERCENT . '% advance (Rs. ' . number_format((float) $order->advance_amount, 2) . ') has been paid.');
                }

                if ($order->status !== 'Cancelled' && $validated['status'] === 'Cancelled' && $order->stock_deducted) {
                    // Designed cakes (custom_details) never used stock, so they are not returned.
                    $quantities = DB::table('order_details')
                        ->where('order_id', $id)
                        ->whereNull('custom_details')
                        ->select('product_id', DB::raw('SUM(quantity) as quantity'))
                        ->groupBy('product_id')
                        ->get();

                    foreach ($quantities as $item) {
                        DB::table('products')->where('product_id', $item->product_id)->increment('stock', $item->quantity);
                    }

                    DB::table('orders')->where('order_id', $id)->update([
                        'status' => 'Cancelled',
                        'stock_deducted' => false,
                    ]);
                    OrderStatusUpdate::record($id, 'Cancelled');
                    return true;
                }

                DB::table('orders')->where('order_id', $id)->update(['status' => $validated['status']]);
                OrderStatusUpdate::record($id, $validated['status']);
                return true;
            });
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($statusChanged) {
            $whatsApp->sendStatusUpdate(DB::table('orders')->where('order_id', $id)->first(), $validated['status']);
            $emails->orderStatusChanged($id, $validated['status']);
        }

        return redirect()
            ->route('admin.orders')
            ->with('success', 'Order status updated successfully!');
    }

    public function markBalanceAsPaid(int $id, EmailNotifications $emails): RedirectResponse
    {
        try {
            $balancePaid = DB::transaction(function () use ($id) {
                $order = DB::table('orders')->where('order_id', $id)->lockForUpdate()->first();

                if (!$order || $order->advance_amount === null) {
                    abort(404, 'This order has no advance payment record.');
                }

                if (!$order->advance_paid_at) {
                    throw new \DomainException('The advance payment has not been received yet.');
                }

                if ($order->status === 'Cancelled') {
                    throw new \DomainException('Payment cannot be updated for a cancelled order.');
                }

                if ($order->balance_paid_at) {
                    return null;
                }

                DB::table('orders')->where('order_id', $id)->update([
                    'payment_status' => 'Paid',
                    'balance_paid_at' => now(),
                ]);

                DB::table('custom_cake_requests')->where('order_id', $id)->update([
                    'balance_received' => true,
                    'updated_at' => now(),
                ]);

                return Order::balanceDue($order);
            });
        } catch (\DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($balancePaid !== null) {
            $emails->paymentSuccessful($id, $balancePaid, 'Remaining balance received. Your order is now fully paid.');
            $emails->adminPaymentReceived($id, $balancePaid, 'Remaining balance for customized cake order.');
        }

        return redirect()
            ->route('admin.order-details', $id)
            ->with(
                'success',
                'Remaining balance marked as received. Payment completed!'
            );
    }

    public function updatePaymentStatus(Request $request, int $id, EmailNotifications $emails): RedirectResponse
    {
        $validated = $request->validate([
            'payment_status' => ['required', 'in:Paid,Failed'],
            'payment_note' => ['nullable', 'string', 'max:500'],
        ]);

        $order = DB::table('orders')->where('order_id', $id)->first();
        if (!$order) {
            abort(404);
        }

        if (($order->payment_status ?? 'Unpaid') === $validated['payment_status']) {
            return back()->with('info', 'Payment is already marked as ' . $validated['payment_status'] . '.');
        }

        if ($order->status === 'Cancelled') {
            return back()->with('error', 'Payment cannot be updated for a cancelled order.');
        }

        // Custom cake orders are paid as advance + balance, each with its own action.
        if ($order->advance_amount !== null) {
            return back()->with('error', 'This custom cake order is paid as a ' . Order::ADVANCE_PERCENT . '% advance plus the remaining balance. Use the balance action instead.');
        }

        DB::table('orders')->where('order_id', $id)->update(['payment_status' => $validated['payment_status']]);

        if ($validated['payment_status'] === 'Paid') {
            $emails->paymentSuccessful($id, (float) $order->total, $validated['payment_note'] ?? null);
            $emails->adminPaymentReceived($id, (float) $order->total, $validated['payment_note'] ?? null);

            return back()->with('success', 'Payment marked as received.');
        }

        $emails->paymentFailed($id, $validated['payment_note'] ?? null);

        return back()->with('success', 'Payment marked as failed.');
    }

    public function customers(): View
    {
        return view('admin.customers', [
            'adminTitle' => 'Customers'
        ]);
    }
}
