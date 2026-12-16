<?php

namespace Tests\Feature;

use App\Mail\AdminNotificationMail;
use App\Mail\ContactAcknowledgementMail;
use App\Mail\ContactReplyMail;
use App\Mail\CustomCakeRequestReceivedMail;
use App\Mail\OrderPlacedMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Mail\WelcomeMail;
use App\Models\ContactMessage;
use App\Models\CustomCakeRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmailIntegrationTest extends TestCase
{
    private function product(string $name = 'Email Product'): int
    {
        $categoryId = DB::table('categories')->insertGetId(['category_name' => 'Email Test ' . Str::random(4)]);

        return DB::table('products')->insertGetId([
            'category_id' => $categoryId,
            'name' => $name,
            'price' => 250,
            'stock' => 10,
            'availability_status' => 'available',
        ]);
    }

    private function user(string $role = 'customer', ?string $email = null): User
    {
        return User::create([
            'name' => 'Mail ' . $role,
            'email' => $email ?? Str::random(8) . '@example.com',
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    private function checkoutData(array $extra = []): array
    {
        return $extra + [
            'customer_name' => 'Email Buyer',
            'phone' => '0300 1234567',
            'address' => 'Test address',
            'payment_method' => 'Cash on Delivery',
        ];
    }

    public function test_registration_sends_welcome_email(): void
    {
        Mail::fake();

        $this->post(route('register.store'), [
            'name' => 'New Customer',
            'email' => 'new.customer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('my-account'));

        Mail::assertSent(WelcomeMail::class, fn ($mail) => $mail->hasTo('new.customer@example.com'));
    }

    public function test_guest_checkout_emails_customer_and_admin(): void
    {
        Mail::fake();
        $productId = $this->product('Chocolate Brownie');

        $this->withSession(['cart' => [$productId => 2]])
            ->post(route('checkout.place'), $this->checkoutData(['email' => 'guest@example.com']))
            ->assertRedirect(route('order-confirmation'));

        $order = DB::table('orders')->latest('order_id')->first();
        $this->assertSame('guest@example.com', $order->email);

        Mail::assertSent(OrderPlacedMail::class, function ($mail) use ($order) {
            return $mail->hasTo('guest@example.com')
                && $mail->order->order_id === $order->order_id
                && $mail->items->first()->product_name === 'Chocolate Brownie';
        });
        Mail::assertSent(AdminNotificationMail::class, fn ($mail) => $mail->hasTo('admin@craveable.test') && str_contains($mail->heading, 'New order'));

        $html = (new OrderPlacedMail($order, Mail::sent(OrderPlacedMail::class)->first()->items))->render();
        $this->assertStringContainsString('Chocolate Brownie', $html);
        $this->assertStringContainsString('Rs. 500.00', $html);
    }

    public function test_logged_in_customer_without_checkout_email_uses_account_email(): void
    {
        Mail::fake();
        $customer = $this->user('customer', 'member@example.com');
        $productId = $this->product();

        $this->actingAs($customer)
            ->withSession(['cart' => [$productId => 1]])
            ->post(route('checkout.place'), $this->checkoutData());

        Mail::assertSent(OrderPlacedMail::class, fn ($mail) => $mail->hasTo('member@example.com') && $mail->trackingUrl !== null);
    }

    public function test_guest_without_email_gets_no_customer_email_but_admin_is_notified(): void
    {
        Mail::fake();
        $productId = $this->product();

        $this->withSession(['cart' => [$productId => 1]])->post(route('checkout.place'), $this->checkoutData());

        Mail::assertNotSent(OrderPlacedMail::class);
        Mail::assertSent(AdminNotificationMail::class);
    }

    public function test_invalid_checkout_email_is_rejected(): void
    {
        $productId = $this->product();

        $this->withSession(['cart' => [$productId => 1]])
            ->post(route('checkout.place'), $this->checkoutData(['email' => 'not-an-email']))
            ->assertSessionHasErrors('email');
    }

    public function test_status_change_emails_customer(): void
    {
        Mail::fake();
        $productId = $this->product();
        $this->withSession(['cart' => [$productId => 1]])
            ->post(route('checkout.place'), $this->checkoutData(['email' => 'track@example.com']));
        $orderId = DB::table('orders')->max('order_id');

        $this->actingAs($this->user('admin'))
            ->put(route('admin.update-order-status', $orderId), ['status' => 'Baking'])
            ->assertRedirect(route('admin.orders'));

        Mail::assertSent(OrderStatusUpdatedMail::class, fn ($mail) => $mail->hasTo('track@example.com') && $mail->status === 'Baking');

        $this->put(route('admin.update-order-status', $orderId), ['status' => 'Baking']);
        Mail::assertSent(OrderStatusUpdatedMail::class, 1);
    }

    public function test_contact_form_notifies_admin_and_acknowledges_sender(): void
    {
        Mail::fake();

        $this->post(route('contact.send'), [
            'name' => 'Sara',
            'email' => 'sara@example.com',
            'subject' => 'Bulk order',
            'message' => 'Do you cater for 50 people?',
        ])->assertRedirect(route('contact'));

        Mail::assertSent(ContactAcknowledgementMail::class, fn ($mail) => $mail->hasTo('sara@example.com'));
        Mail::assertSent(AdminNotificationMail::class, fn ($mail) => $mail->hasTo('admin@craveable.test') && $mail->hasReplyTo('sara@example.com'));
    }

    public function test_admin_can_reply_to_contact_message_by_email(): void
    {
        Mail::fake();
        $message = ContactMessage::create([
            'name' => 'Ali',
            'email' => 'ali@example.com',
            'subject' => 'Eggless cakes?',
            'message' => 'Do you have eggless cakes?',
            'created_at' => now(),
        ]);

        $admin = $this->user('admin');
        $this->actingAs($admin)
            ->get(route('admin.contact-messages.show', $message->message_id))
            ->assertOk()
            ->assertSee('Reply by Email');

        $this->actingAs($admin)
            ->post(route('admin.contact-messages.reply', $message->message_id), ['reply_message' => 'Yes, we do!'])
            ->assertSessionHas('success');

        Mail::assertSent(ContactReplyMail::class, fn ($mail) => $mail->hasTo('ali@example.com') && $mail->replyBody === 'Yes, we do!');

        $this->actingAs($admin)
            ->post(route('admin.contact-messages.reply', $message->message_id), ['reply_message' => ''])
            ->assertSessionHasErrors('reply_message');
    }

    public function test_custom_cake_request_emails_customer_and_admin(): void
    {
        Mail::fake();

        $this->post(route('custom-cake.store'), [
            'advance_agreed' => '1',
            'customer_name' => 'Hina',
            'phone' => '03001234567',
            'email' => 'hina@example.com',
            'delivery_address' => 'House 2',
            'flavour' => 'Vanilla',
            'size' => '2 LB',
            'design_description' => 'Unicorn cake',
        ])->assertRedirect();

        $request = CustomCakeRequest::first();
        Mail::assertSent(CustomCakeRequestReceivedMail::class, fn ($mail) => $mail->hasTo('hina@example.com'));
        Mail::assertSent(AdminNotificationMail::class, fn ($mail) => str_contains($mail->heading, 'custom cake request #' . $request->request_id));
        $this->assertStringContainsString($request->token, (new CustomCakeRequestReceivedMail($request))->render());
    }

    public function test_confirmed_custom_cake_order_emails_customer_with_tracking_link(): void
    {
        Mail::fake();
        $this->product('Customized Cake');
        $request = CustomCakeRequest::create([
            'token' => (string) Str::uuid(),
            'customer_name' => 'Hina',
            'phone' => '03001234567',
            'email' => 'hina@example.com',
            'delivery_address' => 'House 2',
            'flavour' => 'Vanilla',
            'size' => '2 LB',
            'design_description' => 'Unicorn cake',
            'status' => 'Contacted',
        ]);

        $this->actingAs($this->user('admin'))->post(
            route('admin.custom-cake-requests.confirm', $request->request_id),
            ['final_price' => 5000, 'advance_amount' => 2000, 'advance_received' => '1']
        )->assertRedirect();

        Mail::assertSent(OrderPlacedMail::class, fn ($mail) => $mail->hasTo('hina@example.com') && str_contains($mail->trackingUrl, $request->token));
        Mail::assertNotSent(AdminNotificationMail::class);
    }

    public function test_missing_customized_cake_product_shows_error_instead_of_crashing(): void
    {
        $request = CustomCakeRequest::create([
            'token' => (string) Str::uuid(),
            'customer_name' => 'Hina',
            'phone' => '03001234567',
            'delivery_address' => 'House 2',
            'flavour' => 'Vanilla',
            'size' => '2 LB',
            'design_description' => 'Unicorn cake',
            'status' => 'Contacted',
        ]);
        DB::table('products')->whereRaw('LOWER(name) = ?', ['customized cake'])->delete();

        $this->actingAs($this->user('admin'))
            ->from(route('admin.custom-cake-requests.show', $request->request_id))
            ->post(route('admin.custom-cake-requests.confirm', $request->request_id), ['final_price' => 5000, 'advance_amount' => 2000, 'advance_received' => '1'])
            ->assertRedirect(route('admin.custom-cake-requests.show', $request->request_id))
            ->assertSessionHas('error');
    }

    public function test_mail_failure_does_not_block_the_order(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 1]);
        $productId = $this->product();

        $this->withSession(['cart' => [$productId => 1]])
            ->post(route('checkout.place'), $this->checkoutData(['email' => 'guest@example.com']))
            ->assertRedirect(route('order-confirmation'));

        $this->assertSame(1, DB::table('orders')->count());
    }

    public function test_test_email_command_sends_mail(): void
    {
        Mail::fake();

        $this->assertSame(0, Artisan::call('app:test-email', ['to' => 'dev@example.com']));

        Mail::assertSent(AdminNotificationMail::class, fn ($mail) => $mail->hasTo('dev@example.com'));
    }
}
