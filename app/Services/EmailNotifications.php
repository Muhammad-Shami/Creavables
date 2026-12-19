<?php

namespace App\Services;

use App\Models\ContactMessage;
use App\Models\CustomCakeRequest;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Every customer and admin email the store sends, delivered through Brevo.
 * Each method is safe to call: failures are logged and never break the request.
 */
class EmailNotifications
{
    public function __construct(private BrevoMailer $mailer)
    {
    }

    // ---------------------------------------------------------------
    // Customer emails
    // ---------------------------------------------------------------

    public function welcome(User $user): bool
    {
        return $this->mailer->send($user->email, $user->name, 'Welcome to Craveable, ' . $user->name . '!', 'emails.customer.welcome', [
            'user' => $user,
        ]);
    }

    /**
     * Email verification. The sign-in flow decides when to send it and builds the link;
     * pass a signed verification URL, and optionally a short code to show as well.
     *
     * Example:
     *   $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
     *       'id' => $user->user_id, 'hash' => sha1($user->email),
     *   ]);
     *   app(EmailNotifications::class)->verifyEmail($user, $url);
     */
    public function verifyEmail(User $user, string $verificationUrl, ?string $code = null, int $expiresInMinutes = 60): bool
    {
        return $this->mailer->send($user->email, $user->name, 'Verify your email for Craveable', 'emails.customer.verify-email', [
            'user' => $user,
            'verificationUrl' => $verificationUrl,
            'code' => $code,
            'expiresIn' => $expiresInMinutes,
        ]);
    }

    public function loginAlert(User $user, array $device): bool
    {
        return $this->mailer->send($user->email, $user->name, 'New sign-in to your Craveable account', 'emails.customer.login-alert', [
            'user' => $user,
            'device' => $device,
        ]);
    }

    public function forgotPassword(User $user, string $token): bool
    {
        $resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);

        return $this->mailer->send($user->email, $user->name, 'Reset your Craveable password', 'emails.customer.forgot-password', [
            'user' => $user,
            'resetUrl' => $resetUrl,
            'expiresIn' => (int) config('auth.passwords.users.expire', 60),
        ]);
    }

    public function orderPlaced(int $orderId): bool
    {
        return $this->sendOrderEmail($orderId, 'We received your order #' . $orderId, 'emails.customer.order-placed');
    }

    public function orderConfirmed(int $orderId): bool
    {
        return $this->sendOrderEmail($orderId, 'Your order #' . $orderId . ' is confirmed', 'emails.customer.order-confirmed');
    }

    public function orderShipped(int $orderId): bool
    {
        return $this->sendOrderEmail($orderId, 'Your order #' . $orderId . ' is out for delivery', 'emails.customer.order-shipped');
    }

    public function orderDelivered(int $orderId): bool
    {
        return $this->sendOrderEmail($orderId, 'Your order #' . $orderId . ' has been delivered', 'emails.customer.order-delivered');
    }

    public function orderCancelled(int $orderId): bool
    {
        return $this->sendOrderEmail($orderId, 'Your order #' . $orderId . ' has been cancelled', 'emails.customer.order-cancelled');
    }

    public function paymentSuccessful(int $orderId, float $amount, ?string $note = null): bool
    {
        return $this->sendOrderEmail($orderId, 'Payment received for order #' . $orderId, 'emails.customer.payment-successful', [
            'amount' => $amount,
            'note' => $note,
        ]);
    }

    public function paymentFailed(int $orderId, ?string $reason = null): bool
    {
        return $this->sendOrderEmail($orderId, 'Payment issue with order #' . $orderId, 'emails.customer.payment-failed', [
            'reason' => $reason,
        ]);
    }

    public function customCakeRequestReceived(CustomCakeRequest $request): bool
    {
        $email = $request->email;
        if (blank($email) && $request->user_id) {
            $email = DB::table('users')->where('user_id', $request->user_id)->value('email');
        }

        return $this->mailer->send($email, $request->customer_name, 'We received your custom cake request #' . $request->request_id, 'emails.customer.custom-cake-request-received', [
            'cakeRequest' => $request,
            'trackUrl' => route('custom-cake.track', $request->token),
        ]);
    }

    /**
     * Sent when the admin approves a custom cake request with a final price,
     * so the customer can pay the advance online from their request page.
     */
    public function customCakeQuote(CustomCakeRequest $request): bool
    {
        $email = $request->email;
        if (blank($email) && $request->user_id) {
            $email = DB::table('users')->where('user_id', $request->user_id)->value('email');
        }

        $finalPrice = (float) $request->final_price;
        $advance = (float) $request->advanceDue();

        return $this->mailer->send($email, $request->customer_name, 'Your custom cake price is ready - request #' . $request->request_id, 'emails.customer.custom-cake-quote', [
            'cakeRequest' => $request,
            'finalPrice' => $finalPrice,
            'advance' => $advance,
            'balance' => max(0, $finalPrice - $advance),
            'percent' => CustomCakeRequest::ADVANCE_PERCENT,
            'payUrl' => route('custom-cake.track', $request->token),
        ]);
    }

    /**
     * Sent when the admin confirms a custom cake request and turns it into an order.
     */
    public function customCakeRequestApproved(CustomCakeRequest $request, int $orderId): bool
    {
        $data = $this->orderData($orderId);
        if (!$data) {
            return false;
        }

        $email = $request->email ?: $data['email'];
        $finalPrice = (float) $request->final_price;
        $advance = (float) $request->advance_amount;

        return $this->mailer->send($email, $request->customer_name, 'Your custom cake request #' . $request->request_id . ' is approved', 'emails.customer.custom-cake-request-approved', $data + [
            'cakeRequest' => $request,
            'finalPrice' => $finalPrice,
            'advance' => $advance,
            'balance' => max(0, $finalPrice - $advance),
            'trackUrl' => route('custom-cake.track', $request->token),
        ]);
    }

    public function reviewApproved(ProductReview $review): bool
    {
        $review->loadMissing('user', 'product');
        if (!$review->user) {
            return false;
        }

        return $this->mailer->send($review->user->email, $review->user->name, 'Your review is now live on Craveable', 'emails.customer.review-approved', [
            'review' => $review,
            'productUrl' => route('product-details', $review->product_id) . '#reviews',
        ]);
    }

    /**
     * Sends the matching customer email when an admin changes an order status.
     */
    public function orderStatusChanged(int $orderId, string $status): bool
    {
        return match ($status) {
            'Confirmed' => $this->orderConfirmed($orderId),
            'Out for Delivery' => $this->orderShipped($orderId),
            'Delivered' => $this->orderDelivered($orderId),
            'Cancelled' => $this->orderCancelled($orderId),
            default => false,
        };
    }

    /**
     * Admin reply to a contact form message (used by the Contact Messages page).
     */
    public function contactReply(ContactMessage $message, string $reply): bool
    {
        return $this->mailer->send($message->email, $message->name, 'Re: ' . $message->subject, 'emails.customer.contact-reply', [
            'contact' => $message,
            'reply' => $reply,
        ], $this->mailer->adminEmail());
    }

    // ---------------------------------------------------------------
    // Admin emails
    // ---------------------------------------------------------------

    public function adminNewCustomer(User $user): bool
    {
        return $this->mailer->sendToAdmin('New customer registered: ' . $user->name, 'emails.admin.new-customer', [
            'user' => $user,
            'adminUrl' => route('admin.customers.show', $user->user_id),
        ]);
    }

    public function adminNewCustomCakeRequest(CustomCakeRequest $request): bool
    {
        return $this->mailer->sendToAdmin('New custom cake request #' . $request->request_id . ' from ' . $request->customer_name, 'emails.admin.new-custom-cake-request', [
            'cakeRequest' => $request,
            'adminUrl' => route('admin.custom-cake-requests.show', $request->request_id),
        ], $request->email ?: null);
    }

    public function adminNewOrder(int $orderId): bool
    {
        $data = $this->orderData($orderId);
        if (!$data) {
            return false;
        }

        return $this->mailer->sendToAdmin('New order #' . $orderId . ' — Rs. ' . number_format((float) $data['order']->total, 2), 'emails.admin.new-order', $data + [
            'adminUrl' => route('admin.order-details', $orderId),
        ]);
    }

    public function adminPaymentReceived(int $orderId, float $amount, ?string $note = null): bool
    {
        $data = $this->orderData($orderId);
        if (!$data) {
            return false;
        }

        return $this->mailer->sendToAdmin('Payment received for order #' . $orderId, 'emails.admin.payment-received', $data + [
            'amount' => $amount,
            'note' => $note,
            'adminUrl' => route('admin.order-details', $orderId),
        ]);
    }

    public function adminLowStock(object $product, int $stock): bool
    {
        return $this->mailer->sendToAdmin('Low stock: ' . $product->name . ' (' . $stock . ' left)', 'emails.admin.low-stock', [
            'product' => $product,
            'stock' => $stock,
            'threshold' => $this->lowStockThreshold(),
            'adminUrl' => route('admin.edit-product', $product->product_id),
        ]);
    }

    public function adminNewReview(ProductReview $review): bool
    {
        $review->loadMissing('user', 'product');

        return $this->mailer->sendToAdmin('New review to approve: ' . ($review->product?->name ?? 'Product'), 'emails.admin.new-review', [
            'review' => $review,
            'adminUrl' => route('admin.reviews.index'),
        ]);
    }

    /**
     * Sends a low stock alert for each product whose stock just dropped to or below the threshold.
     *
     * @param array<int,int> $previousStock product_id => stock before the change
     */
    public function checkLowStock(array $previousStock): void
    {
        if (empty($previousStock)) {
            return;
        }

        $threshold = $this->lowStockThreshold();

        try {
            $products = DB::table('products')->whereIn('product_id', array_keys($previousStock))->get();
        } catch (Throwable $e) {
            Log::warning('Low stock check failed', ['error' => $e->getMessage()]);
            return;
        }

        foreach ($products as $product) {
            $before = (int) ($previousStock[$product->product_id] ?? 0);
            $now = (int) $product->stock;

            if ($before > $threshold && $now <= $threshold) {
                $this->adminLowStock($product, $now);
            }
        }
    }

    public function lowStockThreshold(): int
    {
        return max(0, (int) config('services.brevo.low_stock_threshold', 5));
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    private function sendOrderEmail(int $orderId, string $subject, string $view, array $extra = []): bool
    {
        $data = $this->orderData($orderId);
        if (!$data || !$data['email']) {
            return false;
        }

        return $this->mailer->send($data['email'], $data['order']->customer_name, $subject, $view, $data + $extra + [
            'orderUrl' => $data['order']->user_id ? route('my-orders.details', $orderId) : null,
        ]);
    }

    /**
     * Loads an order, its items and the best email address for the customer.
     */
    private function orderData(int $orderId): ?array
    {
        try {
            $order = DB::table('orders')->where('order_id', $orderId)->first();
            if (!$order) {
                return null;
            }

            $items = DB::table('order_details as od')
                ->leftJoin('products as p', 'od.product_id', '=', 'p.product_id')
                ->where('od.order_id', $orderId)
                ->select('od.product_id', 'od.quantity', 'od.option_name', 'od.custom_details', 'od.unit_price', 'od.subtotal', 'p.name as product_name')
                ->get();

            $email = $order->email ?? null;
            if (blank($email) && $order->user_id) {
                $email = DB::table('users')->where('user_id', $order->user_id)->value('email');
            }

            return ['order' => $order, 'items' => $items, 'email' => $email ?: null];
        } catch (Throwable $e) {
            Log::warning('Could not load order for email', ['order_id' => $orderId, 'error' => $e->getMessage()]);
            return null;
        }
    }
}
