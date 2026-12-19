<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductOrderRule;
use App\Models\ContactMessage;
use App\Models\CustomerReview;
use App\Models\DietaryTag;
use App\Models\Order;
use App\Models\OrderStatusUpdate;
use App\Models\ProductReview;
use App\Services\EmailNotifications;
use App\Services\PhoneVerificationService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Support\Facades\Log;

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

        $parts = array_map(fn($key) => $this->cartKeyParts((string) $key), array_keys($cart));
        $productIds = array_unique(array_column($parts, 'product_id'));
        $products = DB::table('products')
            ->whereIn('product_id', $productIds)
            ->get(['product_id', 'category_id']);

        $categoryTotals = [];

        $productById = $products->keyBy('product_id');
        foreach ($parts as $part) {
            $product = $productById->get($part['product_id']);
            if (!$product) {
                continue;
            }
            $categoryId = (int) $product->category_id;

            $categoryTotals[$categoryId] =
                ($categoryTotals[$categoryId] ?? 0)
                + (int) ($cart[$part['key']] ?? 0);
        }

        $errors = [];
        $rules = ProductOrderRule::with('category')->get();
        foreach ($rules as $rule) {
            $quantity = $categoryTotals[$rule->category_id] ?? 0;
            if ($quantity > 0 && $quantity < (int) $rule->minimum_quantity) {
                $name = $rule->category?->category_name ?? 'Products in this category';
                $errors[] = "{$name} require at least {$rule->minimum_quantity} pieces in total. You currently have {$quantity}.";
            }
        }

        return $errors;
    }

    /**
     * Cart keys look like "5" (product), "5:12" (product + size option)
     * or "7:cake-ab12cd34" (a cake made with the Live Cake Designer).
     */
    private function cartKeyParts(string $key): array
    {
        $parts = explode(':', $key, 2);
        $designKey = isset($parts[1]) && str_starts_with($parts[1], 'cake-') ? $parts[1] : null;

        return [
            'key' => $key,
            'product_id' => (int) $parts[0],
            'option_id' => isset($parts[1]) && !$designKey ? (int) $parts[1] : null,
            'design_key' => $designKey,
        ];
    }

    private function cartLines(array $cart): \Illuminate\Support\Collection
    {
        if (!$cart) {
            return collect();
        }

        $parts = array_map(fn($key) => $this->cartKeyParts((string) $key), array_keys($cart));
        $products = DB::table('products')->whereIn('product_id', array_unique(array_column($parts, 'product_id')))->get()->keyBy('product_id');
        $optionIds = array_values(array_filter(array_column($parts, 'option_id')));
        $options = $optionIds ? DB::table('product_options')->whereIn('option_id', $optionIds)->get()->keyBy('option_id') : collect();

        return collect($parts)->map(function ($part) use ($cart, $products, $options) {
            $product = $products->get($part['product_id']);
            if (!$product) {
                return null;
            }

            $line = clone $product;
            $line->line_key = $part['key'];
            $line->design_key = $part['design_key'];
            $line->custom_details = null;

            // Designed cakes are made to order, so their price comes from the saved design
            // and normal stock limits do not apply.
            if ($part['design_key']) {
                $design = session('cake_designs.' . $part['design_key']);
                if (!$design) {
                    return null;
                }
                $line->option_id = null;
                $line->option_error = false;
                $line->option_name = 'Live Cake Design';
                $line->custom_details = $design['summary'];
                $line->price = $design['price'];
                $line->stock = 99;
                $line->quantity = (int) $cart[$part['key']];
                $line->subtotal = (float) $line->price * $line->quantity;
                return $line;
            }

            $line->option_id = $part['option_id'];
            $option = $part['option_id'] ? $options->get($part['option_id']) : null;
            $line->option_error = $part['option_id'] && (!$option || (int) $option->product_id !== (int) $product->product_id || !$option->is_available);
            $line->option_name = $option && (int) $option->product_id === (int) $product->product_id ? $option->option_name : null;
            $line->price = $line->option_name ? $option->price : $product->price;
            $line->quantity = (int) $cart[$part['key']];
            $line->subtotal = (float) $line->price * $line->quantity;
            return $line;
        })->filter()->values();
    }

    private function availabilityError($line, int $quantity): ?string
    {
        if (!empty($line->option_error)) {
            return 'The selected product size is no longer available. Please remove it and choose another size.';
        }
        if ($line->availability_status === 'coming_soon') {
            return "{$line->name} is coming soon and cannot be ordered yet.";
        }
        if ($quantity > (int) $line->stock) {
            return (int) $line->stock === 0
                ? "{$line->name} is currently out of stock."
                : "Only {$line->stock} of {$line->name} are currently available.";
        }
        return null;
    }

    public function home(): View
    {
        return $this->page('pages.home', 'Home', [
            'catalog' => $this->catalog(),
            'featuredProducts' => Product::with('category')
                ->whereDoesntHave('category', fn($query) => $query->whereRaw('LOWER(category_name) = ?', ['ice cream']))
                ->whereRaw('LOWER(name) NOT LIKE ?', ['%ice cream%'])
                ->orderBy('product_id')->limit(3)->get(),
            'reviews' => CustomerReview::latest()->limit(6)->get(),
        ]);
    }

    public function submitReview(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:120',
            'rating' => 'required|integer|between:1,5',
            'review' => 'required|string|min:10|max:1000',
        ]);

        CustomerReview::create($validated);

        return redirect()->route('home', [], 303)->with('review_success', 'Thank you! Your review has been shared.');
    }

    public function about(): View
    {
        return $this->page('pages.about', 'About Us');
    }

    public function shop(): View
    {
        $products = Product::with('category', 'dietaryTags')
            ->whereDoesntHave('category', fn($query) => $query->whereRaw('LOWER(category_name) = ?', ['ice cream']))
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%ice cream%'])
            ->orderByDesc('created_at')
            ->get();

        $categories = Category::whereRaw('LOWER(category_name) <> ?', ['ice cream'])
            ->orderBy('category_id')
            ->get();

        return $this->page('pages.shop', 'Shop', [
            'products' => $products,
            'categories' => $categories,
            'dietaryTags' => DietaryTag::orderBy('tag_name')->get(),
        ]);
    }

    public function productDetails(?int $id = null): View|RedirectResponse
    {
        if ($id === null) {
            return $this->shop();
        }

        $product = Product::with([
            'category',
            'dietaryTags',
            'options' => function ($query) {
                $query->where('is_available', true);
            }
        ])->findOrFail($id);

        if (
            strcasecmp((string) ($product->category?->category_name ?? ''), 'ice cream') === 0
            || stripos($product->name, 'ice cream') !== false
        ) {
            abort(404);
        }

        $minimumQuantity = ProductOrderRule::where(
            'category_id',
            $product->category_id
        )->value('minimum_quantity');

        $reviews = ProductReview::with('user')
            ->where('product_id', $id)
            ->where('status', 'approved')
            ->latest()
            ->get();

        // Only customers with a delivered order of this product may review it, once.
        $hasReviewed = Auth::check() && ProductReview::where('product_id', $id)->where('user_id', Auth::id())->exists();
        $reviewPending = $hasReviewed && ProductReview::where('product_id', $id)->where('user_id', Auth::id())->where('status', 'pending')->exists();
        $canReview = Auth::check()
            && Auth::user()->isCustomer()
            && !$hasReviewed
            && $this->hasPurchasedProduct(Auth::id(), $id);

        return $this->page('pages.product-details', 'Product Details', [
            'product' => $product,
            'minimumQuantity' => $minimumQuantity,
            'reviews' => $reviews,
            'averageRating' => round((float) $reviews->avg('rating'), 1),
            'canReview' => $canReview,
            'hasReviewed' => $hasReviewed,
            'reviewPending' => $reviewPending,
        ]);
    }

    private function hasPurchasedProduct(int $userId, int $productId): bool
    {
        return DB::table('orders')
            ->join('order_details', 'orders.order_id', '=', 'order_details.order_id')
            ->where('orders.user_id', $userId)
            ->where('orders.status', 'Delivered')
            ->where('order_details.product_id', $productId)
            ->exists();
    }

    public function storeProductReview(Request $request, int $id, EmailNotifications $emails): RedirectResponse
    {
        $product = Product::findOrFail($id);

        if (!$this->hasPurchasedProduct(Auth::id(), $product->product_id)) {
            return redirect()->route('product-details', $id)
                ->with('error', 'You can review this product after your order of it has been delivered.');
        }

        if (ProductReview::where('product_id', $id)->where('user_id', Auth::id())->exists()) {
            return redirect()->route('product-details', $id)
                ->with('error', 'You have already reviewed this product.');
        }

        $validated = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'review' => 'required|string|min:10|max:1000',
            'photos' => 'nullable|array|max:3',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'photos.max' => 'You can upload up to 3 photos.',
            'photos.*.image' => 'Each photo must be an image.',
            'photos.*.mimes' => 'Photos must be JPG, PNG or WEBP files.',
            'photos.*.max' => 'Each photo must be 2 MB or smaller.',
        ]);

        $photos = [];
        foreach ($request->file('photos', []) as $photo) {
            $photos[] = $photo->store('product-reviews', 'public');
        }

        $review = ProductReview::create([
            'product_id' => $id,
            'user_id' => Auth::id(),
            'rating' => $validated['rating'],
            'review' => $validated['review'],
            'photos' => $photos ?: null,
            'status' => 'pending',
        ]);

        $emails->adminNewReview($review);

        return redirect()->route('product-details', $id)
            ->with('success', 'Thank you! Your review has been submitted and will appear once it is approved.');
    }

    public function cart(Request $request): View
    {
        $cart = $request->session()->get('cart', []);
        $products = collect();

        if (!empty($cart)) {
            $products = $this->cartLines($cart);
        }

        return $this->page('pages.cart', 'Shopping Cart', [
            'products' => $products,
            'total' => $products->sum('subtotal'),
            'suggestions' => $this->pairsWellWith($products),
        ]);
    }

    /**
     * "Pairs Well With" suggestions: products the admin marked as add-ons
     * (candles, chocolates, greeting cards...) that are in stock and not already in the cart.
     */
    private function pairsWellWith(\Illuminate\Support\Collection $cartLines): \Illuminate\Support\Collection
    {
        if ($cartLines->isEmpty()) {
            return collect();
        }

        $suggestions = DB::table('products')
            ->where('pairs_well', true)
            ->where('availability_status', 'available')
            ->where('stock', '>', 0)
            ->whereNotIn('product_id', $cartLines->pluck('product_id')->all())
            ->whereRaw('LOWER(name) NOT LIKE ?', ['%ice cream%'])
            ->whereNotIn('category_id', DB::table('categories')->whereRaw('LOWER(category_name) = ?', ['ice cream'])->select('category_id'))
            // Products with size options need a choice on their own page.
            ->whereNotIn('product_id', DB::table('product_options')->where('is_available', true)->select('product_id'))
            ->orderBy('price')
            ->orderBy('product_id')
            ->get();

        // Show each category as its own group, with party add-ons first.
        $names = DB::table('categories')->pluck('category_name', 'category_id');
        foreach ($suggestions as $suggestion) {
            $suggestion->group = $names[$suggestion->category_id] ?? 'More treats';
        }
        $suggestions = $suggestions->sortBy(fn($item) => $item->group === 'Party Add-ons' ? 0 : 1)->values();

        // Add the category minimum (e.g. chocolates sold in sets) so checkout is not blocked.
        $minimums = ProductOrderRule::pluck('minimum_quantity', 'category_id');
        foreach ($suggestions as $suggestion) {
            $suggestion->add_quantity = max(1, min((int) ($minimums[$suggestion->category_id] ?? 1), (int) $suggestion->stock));
        }

        return $suggestions;
    }

    public function addToCart(Request $request, int $id): RedirectResponse
    {
        $product = DB::table('products')
            ->where('product_id', $id)
            ->first();

        if (!$product) {
            abort(404);
        }

        $categoryName = DB::table('categories')
            ->where('category_id', $product->category_id)
            ->value('category_name');

        if (
            strcasecmp((string) $categoryName, 'ice cream') === 0
            || stripos($product->name, 'ice cream') !== false
        ) {
            abort(404);
        }

        if ($product->availability_status === 'coming_soon') {
            return back()->with('error', 'This product is coming soon and cannot be added to your cart yet.');
        }

        $hasOptions = DB::table('product_options')->where('product_id', $id)->where('is_available', true)->exists();
        $option = null;
        if ($request->filled('option_id')) {
            $option = DB::table('product_options')->where('option_id', $request->input('option_id'))
                ->where('product_id', $id)->where('is_available', true)->first();
            if (!$option) {
                return back()->with('error', 'Please choose an available product size.');
            }
        }
        if ($hasOptions && !$option) {
            return back()->with('error', 'Please choose a product size before adding it to your cart.');
        }

        // Dates and chocolates can be added one flavour at a time.
        // Other categories keep their existing minimum quantity.
        $rule = ProductOrderRule::where('category_id', $product->category_id)->first();
        $minimumQuantity = $rule && (int) $rule->minimum_quantity > 1 ? 1 : ((int) ($rule->minimum_quantity ?? 1));

        $validated = $request->validate([
            'quantity' => [
                'required',
                'integer',
                'min:' . $minimumQuantity,
                'max:99',
            ],
        ]);

        $cart = $request->session()->get('cart', []);
        $key = $option ? "{$id}:{$option->option_id}" : (string) $id;
        $newQuantity = ($cart[$key] ?? 0) + $validated['quantity'];

        if ($newQuantity > 99) {
            return redirect()->route('cart')
                ->with('error', 'Maximum quantity per flavour is 99.');
        }

        $newTotal = $newQuantity;
        foreach ($cart as $existingKey => $quantity) {
            $existingParts = $this->cartKeyParts((string) $existingKey);
            if ((string) $existingKey !== $key && $existingParts['product_id'] === $id && !$existingParts['design_key']) {
                $newTotal += (int) $quantity;
            }
        }
        $product->quantity = $newTotal;
        if ($error = $this->availabilityError($product, $newTotal)) {
            return back()->with('error', $error);
        }
        $cart[$key] = $newQuantity;

        $request->session()->put('cart', $cart);

        return redirect()->route('cart')
            ->with('success', 'Product added to your cart successfully!');
    }

    public function updateCart(Request $request, string $id): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1|max:99',
        ]);

        $cart = $request->session()->get('cart', []);

        if (!isset($cart[$id])) {
            return redirect()->route('cart')
                ->with('error', 'Product not found in your cart.');
        }

        $parts = $this->cartKeyParts($id);
        $product = DB::table('products')->where('product_id', $parts['product_id'])->first();
        if (!$product || $product->availability_status === 'coming_soon') {
            $message = 'This product is no longer available to order.';
            return $request->expectsJson() ? response()->json(['message' => $message], 422) : back()->with('error', $message);
        }
        if ($parts['option_id']) {
            $optionAvailable = DB::table('product_options')
                ->where('option_id', $parts['option_id'])
                ->where('product_id', $parts['product_id'])
                ->where('is_available', true)
                ->exists();
            if (!$optionAvailable) {
                $message = 'The selected product size is no longer available.';
                return $request->expectsJson() ? response()->json(['message' => $message], 422) : back()->with('error', $message);
            }
        }
        $product->quantity = $validated['quantity'];
        $productQuantity = 0;
        foreach ($cart as $lineKey => $quantity) {
            $lineParts = $this->cartKeyParts((string) $lineKey);
            if ($lineParts['product_id'] === $parts['product_id'] && !$lineParts['design_key']) {
                $productQuantity += (int) ((string) $lineKey === (string) $id ? $validated['quantity'] : $quantity);
            }
        }
        // Designed cakes are made to order and skip the stock check.
        if (!$parts['design_key'] && $error = $this->availabilityError($product, $productQuantity)) {
            return $request->expectsJson() ? response()->json(['message' => $error], 422) : back()->with('error', $error);
        }
        $cart[$id] = $validated['quantity'];
        $request->session()->put('cart', $cart);

        if ($request->expectsJson()) {
            $lines = $this->cartLines($cart);
            $line = $lines->firstWhere('line_key', $id);
            $total = $lines->sum('subtotal');

            return response()->json([
                'quantity' => (int) $validated['quantity'],
                'subtotal' => $line?->subtotal ?? 0,
                'total' => $total,
                'cart_count' => array_sum($cart),
            ]);
        }

        return redirect()->route('cart')
            ->with('success', 'Cart quantity updated successfully!');
    }

    public function removeFromCart(string $id): RedirectResponse
    {
        $cart = session()->get('cart', []);

        if (!isset($cart[$id])) {
            return redirect()->route('cart')
                ->with('error', 'Product not found in your cart.');
        }

        unset($cart[$id]);
        session()->put('cart', $cart);

        $designKey = $this->cartKeyParts($id)['design_key'];
        if ($designKey) {
            session()->forget('cake_designs.' . $designKey);
        }

        return redirect()->route('cart')
            ->with('success', 'Product removed from your cart!');
    }

    public function checkout(Request $request, PhoneVerificationService $phones): View|RedirectResponse
    {
        if ($redirect = $this->requireVerifiedCustomerPhone()) {
            return $redirect;
        }

        $cart = $request->session()->get('cart', []);

        if (empty($cart)) {
            return redirect()->route('shop')
                ->with('error', 'Your cart is empty. Please add products first.');
        }

        $products = $this->cartLines($cart);

        if ($products->isEmpty()) {
            return redirect()->route('shop')
                ->with('error', 'Your cart is empty. Please add products first.');
        }

        // Check combined minimum quantities before showing checkout.
        foreach ($products as $product) {
            if ($error = $this->availabilityError($product, (int) $product->quantity)) {
                return redirect()->route('cart')->with('error', $error);
            }
        }

        $minimumErrors = $this->cartMinimumErrors($cart);

        if (!empty($minimumErrors)) {
            return redirect()->route('cart')
                ->with('error', implode(' ', $minimumErrors));
        }

        $customCakeTotal = $this->customCakeTotal($products);
        $customer = Auth::user()?->isCustomer() ? Auth::user() : null;

        return $this->page('pages.checkout', 'Checkout', [
            'products' => $products,
            'total' => $products->sum('subtotal'),
            'customCakeTotal' => $customCakeTotal,
            'advance' => Order::advanceFor($customCakeTotal),
            'customer' => $customer,
            'phoneVerificationOn' => PhoneVerificationService::enabled(),
            'verifiedPhone' => $customer
                ? PhoneVerificationService::normalize($customer->phone)
                : $phones->sessionVerifiedPhone($request),
            'pendingPhone' => $request->session()->get('visitor_phone_pending'),
        ]);
    }

    // Price of the Live Cake Designer cakes in the cart; these need a 30% advance.
    private function customCakeTotal(\Illuminate\Support\Collection $lines): float
    {
        return round((float) $lines->filter(fn ($line) => $line->design_key)->sum(fn ($line) => (float) $line->price * (int) $line->quantity), 2);
    }

    // A signed-in customer must verify their phone number before ordering.
    private function requireVerifiedCustomerPhone(): ?RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->needsPhoneVerification()) {
            return null;
        }

        session()->put('url.intended', route('checkout'));

        return redirect()->route('phone.verify.notice')
            ->with('info', 'Please verify your phone number before placing an order.');
    }

    public function placeOrder(Request $request, WhatsAppService $whatsApp, EmailNotifications $emails, \App\Services\SafepayService $safepay, PhoneVerificationService $phones): RedirectResponse
    {
        if ($redirect = $this->requireVerifiedCustomerPhone()) {
            return $redirect;
        }

        // Signed-in customers always order with their verified number.
        $customer = Auth::user()?->isCustomer() ? Auth::user() : null;
        if ($customer && PhoneVerificationService::enabled()) {
            $request->merge(['phone' => PhoneVerificationService::display($customer->phone)]);
        }

        $validated = $request->validate([
            'customer_name' => 'required|string|max:120',
            'phone' => ['required', 'string', 'max:30', 'regex:/^(\+92|0)[ -]?3\d{2}[ -]?\d{7}$/'],
            'email' => 'nullable|email|max:150',
            'address' => 'required|string',
            'city' => 'nullable|string|max:100',
            'instructions' => 'nullable|string',
            'payment_method' => 'required|in:Cash on Delivery,Safepay',
            'quantities' => 'sometimes|array',
            'quantities.*' => 'required|integer|min:1|max:99',
            'whatsapp_opt_in' => 'nullable|boolean',
            ...\App\Models\WhatsAppSubscriber::rules(),
        ], [
            'phone.regex' => 'Enter a Pakistani mobile number: +92 followed by 10 digits (+923001234567) or 11 digits starting with 03 (03001234567).',
        ]);

        if (!$phones->isVerifiedForVisitor($request, $validated['phone'])) {
            return back()->withInput()->withErrors([
                'phone' => 'Please verify your phone number with the SMS code before placing your order.',
            ]);
        }
        $validated['phone'] = PhoneVerificationService::normalize($validated['phone']);

        $cart = $request->session()->get('cart', []);

        if (empty($cart)) {
            return redirect()->route('shop')
                ->with('error', 'Your cart is empty. Please add products first.');
        }

        foreach ($validated['quantities'] ?? [] as $lineKey => $quantity) {
            if (!array_key_exists($lineKey, $cart)) {
                return redirect()->route('cart')
                    ->with('error', 'Your order changed. Please review your cart and try again.');
            }

            $cart[$lineKey] = (int) $quantity;
        }
        $request->session()->put('cart', $cart);

        $products = $this->cartLines($cart);
        if ($products->isEmpty() || $products->count() !== count($cart)) {
            return redirect()->route('cart')
                ->with('error', 'Some products are no longer available. Please review your cart.');
        }

        foreach ($products as $product) {
            if (!isset($cart[$product->line_key]) || (int) $cart[$product->line_key] < 1) {
                return redirect()->route('cart')
                    ->with('error', 'Invalid product quantity in your cart.');
            }
            if ($error = $this->availabilityError($product, (int) $cart[$product->line_key])) {
                return redirect()->route('cart')->with('error', $error);
            }
        }

        // Final protection: check combined minimums before saving the order.
        $minimumErrors = $this->cartMinimumErrors($cart);

        if (!empty($minimumErrors)) {
            return redirect()->route('cart')
                ->with('error', implode(' ', $minimumErrors));
        }

        // Custom cakes are made to order, so 30% of their price must be paid online first.
        if ($this->customCakeTotal($products) > 0 && $validated['payment_method'] !== 'Safepay') {
            return back()->withInput()->withErrors([
                'payment_method' => 'Custom cake orders need a ' . Order::ADVANCE_PERCENT . '% advance paid online. Please choose Pay Online (Safepay).',
            ]);
        }

        $previousStock = [];

        try {
            $orderId = DB::transaction(function () use ($validated, $products, $cart, &$previousStock) {
                // Designed cakes are made to order, so only normal products use stock.
                $quantitiesByProduct = $products->filter(fn($line) => !$line->design_key)->groupBy('product_id')->map(fn($lines) => $lines->sum(fn($line) => (int) $cart[$line->line_key]));
                $lockedProducts = DB::table('products')->whereIn('product_id', $quantitiesByProduct->keys())->lockForUpdate()->get()->keyBy('product_id');
                foreach ($quantitiesByProduct as $productId => $quantity) {
                    $current = $lockedProducts->get($productId);
                    if (!$current || $current->availability_status === 'coming_soon' || (int) $current->stock < $quantity) {
                        throw new \DomainException('Product availability changed. Please review your cart and try again.');
                    }
                    $previousStock[$productId] = (int) $current->stock;
                }

                $optionIds = $products->pluck('option_id')->filter()->unique();
                $lockedOptions = $optionIds->isEmpty()
                    ? collect()
                    : DB::table('product_options')->whereIn('option_id', $optionIds)->lockForUpdate()->get()->keyBy('option_id');

                foreach ($products as $product) {
                    if (!$product->option_id) {
                        continue;
                    }
                    $option = $lockedOptions->get($product->option_id);
                    if (!$option || (int) $option->product_id !== (int) $product->product_id || !$option->is_available) {
                        throw new \DomainException('A selected size is no longer available. Please review your cart and try again.');
                    }
                    $product->option_name = $option->option_name;
                    $product->price = $option->price;
                }

                $orderTotal = $products->sum(fn($product) => (float) $product->price * (int) $cart[$product->line_key]);

                // Prices come from the server (database and saved designs), never from the form.
                $customCakeTotal = round((float) $products->filter(fn ($line) => $line->design_key)
                    ->sum(fn ($line) => (float) $line->price * (int) $cart[$line->line_key]), 2);
                $advance = $customCakeTotal > 0 ? Order::advanceFor($customCakeTotal) : null;

                $orderId = DB::table('orders')->insertGetId([
                    'user_id' => Auth::id(),
                    'customer_name' => $validated['customer_name'],
                    'phone' => $validated['phone'],
                    'email' => $validated['email'] ?? Auth::user()?->email,
                    'address' => $validated['address'],
                    'city' => $validated['city'] ?? null,
                    'instructions' => $validated['instructions'] ?? null,
                    'total' => $orderTotal,
                    'stock_deducted' => true,
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => 'Unpaid',
                    'status' => 'Pending',
                    'order_date' => now(),
                    'whatsapp_opt_in' => (bool) ($validated['whatsapp_opt_in'] ?? false),
                    'advance_amount' => $advance,
                    'balance_amount' => $advance === null ? null : round($orderTotal - $advance, 2),
                ], 'order_id');

                OrderStatusUpdate::record($orderId, 'Pending');

                foreach ($products as $product) {
                    $quantity = (int) $cart[$product->line_key];
                    $unitPrice = (float) $product->price;

                    DB::table('order_details')->insert([
                        'order_id' => $orderId,
                        'product_id' => $product->product_id,
                        'option_name' => $product->option_name,
                        'custom_details' => $product->custom_details,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'subtotal' => $unitPrice * $quantity,
                    ]);
                }

                foreach ($quantitiesByProduct as $productId => $quantity) {
                    DB::table('products')->where('product_id', $productId)->decrement('stock', $quantity);
                }

                return $orderId;
            });
        } catch (\DomainException $exception) {
            return redirect()->route('cart')->with('error', $exception->getMessage());
        }

        if ($validated['payment_method'] === 'Safepay') {
            try {
                $savedOrder = DB::table('orders')
                    ->where('order_id', $orderId)
                    ->first();

                // Custom cake orders pay only the advance online now; the rest is paid later.
                $total = $savedOrder->advance_amount !== null
                    ? (float) $savedOrder->advance_amount
                    : (float) $savedOrder->total;

                // Create payment tracker
                $tracker = $safepay->createTracker($total, (int) $orderId);

                // Generate authentication token
                $authToken = $safepay->createAuthToken();

                // Save tracker against the order
                DB::table('orders')
                    ->where('order_id', $orderId)
                    ->update(['safepay_tracker' => $tracker]);

                // Save order ID in session
                $request->session()->put('safepay_order_id', $orderId);

                // Redirect customer to Safepay
                return redirect()->away(
                    $safepay->checkoutUrl(
                        $tracker,
                        $authToken,
                        route('safepay.complete'),
                        route('safepay.cancel')
                    )
                );
            } catch (\Throwable $exception) {
                Log::error('Safepay checkout initialization failed', [
                    'order_id' => $orderId,
                    'message' => $exception->getMessage(),
                ]);

                $safepay->releaseUnpaidOrder((int) $orderId);

                return redirect()->route('checkout')
                    ->with('error', 'Online payment is not available right now. Please try again or choose Cash on Delivery.');
            }
        }

        $request->session()->forget(['cart', 'cake_designs']);
        $request->session()->put('last_order_id', $orderId);

        \App\Models\WhatsAppSubscriber::subscribeFrom($request);
        $whatsApp->sendOrderConfirmation(DB::table('orders')->where('order_id', $orderId)->first());
        $emails->orderPlaced($orderId);
        $emails->adminNewOrder($orderId);
        $emails->checkLowStock($previousStock);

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
                    'od.option_name',
                    'od.custom_details',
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
            'statusUpdates' => $order ? OrderStatusUpdate::where('order_id', $order->order_id)->orderBy('update_id')->get() : collect(),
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
                'od.option_name',
                'od.custom_details',
                'od.unit_price',
                'od.subtotal',
                'p.name as product_name',
                'p.image as product_image'
            )
            ->get();

        return $this->page('pages.order-details', 'Order Details', [
            'order' => $order,
            'orderItems' => $orderItems,
            'statusUpdates' => $order ? OrderStatusUpdate::where('order_id', $order->order_id)->orderBy('update_id')->get() : collect(),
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
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => ['required', 'string', 'max:30', PhoneVerificationService::rule()],
        ]);

        $user->update(['name' => $validated['name']]);

        $phone = PhoneVerificationService::normalize($validated['phone']);

        if (!PhoneVerificationService::enabled()) {
            $user->forceFill(['phone' => $phone, 'pending_phone' => null])->save();

            return redirect()->route('my-account')
                ->with('success', 'Your profile has been updated successfully!');
        }

        if ($phone === PhoneVerificationService::normalize($user->phone) && $user->phone_verified_at) {
            $user->forceFill(['pending_phone' => null])->save();

            return redirect()->route('my-account')
                ->with('success', 'Your profile has been updated successfully!');
        }

        if (PhoneVerificationService::usedByAnotherAccount($phone, $user->user_id)) {
            return back()->withInput()->withErrors(['phone' => 'This phone number is already verified on another account.']);
        }

        // A new number is not trusted until its SMS code is entered; a verified customer keeps the old one meanwhile.
        $user->forceFill($user->phone_verified_at
            ? ['pending_phone' => $phone]
            : ['phone' => $phone, 'pending_phone' => null])->save();

        session()->put('url.intended', route('my-account'));

        return redirect()->route('phone.verify.notice')
            ->with('info', 'Profile saved. Please verify your new phone number with the SMS code to start using it.');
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
