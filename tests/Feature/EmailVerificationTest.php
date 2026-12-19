<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    private const MESSAGE = 'Please verify your email address before accessing your account.';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.brevo.api_key' => 'test-key', 'services.brevo.sender_email' => 'shop@craveable.test']);
        Http::fake([
            'api.brevo.com/v3/smtp/statistics/events*' => Http::response(['events' => []]),
            'api.brevo.com/*' => Http::response(['messageId' => 'x'], 201),
        ]);
    }

    public function test_full_flow_register_block_resend_verify_and_login(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Sara', 'email' => 'sara@example.com', 'phone' => '03001234567', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('verification.notice'));
        $this->assertGuest();
        $user = User::where('email', 'sara@example.com')->first();
        $this->assertNull($user->email_verified_at);
        $this->assertCount(1, $this->links());

        // Login is refused, and no second email goes out during the cooldown.
        $this->post(route('login.authenticate'), ['email' => 'sara@example.com', 'password' => 'password123'])
            ->assertRedirect(route('verification.notice'))->assertSessionHas('info', self::MESSAGE);
        $this->assertGuest();
        $this->post(route('verification.send'))->assertSessionHas('error');
        $this->assertCount(1, $this->links());
        $this->get(route('verification.notice'))->assertOk()->assertSee('Resend Verification Email');
        $this->get(route('my-account'))->assertRedirect(route('login'));

        $this->travel(61)->seconds();
        $this->post(route('verification.send'))->assertSessionHas('success');
        $this->assertCount(2, $this->links());

        $link = $this->links()[1];
        $this->get($link . 'x')->assertSessionHas('error');
        $this->assertNull($user->fresh()->email_verified_at);

        $this->get($link)->assertRedirect(route('login'))->assertSessionHas('success');
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get($link)->assertSessionHas('info'); // cannot be used again

        $this->post(route('login.authenticate'), ['email' => 'sara@example.com', 'password' => 'password123'])
            ->assertRedirect(route('my-account'));
        $this->assertAuthenticated();
    }

    public function test_expired_link_is_rejected(): void
    {
        $user = $this->unverified();
        $link = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->user_id, 'hash' => sha1($user->email)]);

        $this->travel(61)->minutes();
        $this->get($link)->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_an_already_signed_in_unverified_customer_is_signed_out(): void
    {
        $user = $this->unverified();

        $this->actingAs($user)->get(route('my-account'))->assertRedirect(route('verification.notice'));
        $this->assertGuest();

        $this->actingAs($user->fresh())->getJson(route('shop'))->assertForbidden();
    }

    public function test_a_blocked_email_is_reported_and_the_address_can_be_corrected(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory()); // replace the fake from setUp()
        Http::fake([
            'api.brevo.com/v3/smtp/statistics/events*' => Http::response(['events' => [['event' => 'blocked', 'email' => 'ali@example.com']]]),
            'api.brevo.com/*' => Http::response(['messageId' => 'x'], 201),
        ]);
        $user = $this->unverified();
        $this->withSession(['email_verification_user' => $user->user_id]);

        $this->get(route('verification.notice'))->assertOk()->assertSee('could not deliver')->assertSee('Update and send link');

        $this->post(route('verification.change'), ['email' => 'not-an-email'])->assertSessionHasErrors('email');
        $this->post(route('verification.change'), ['email' => 'Fixed@Example.com'])->assertRedirect(route('verification.notice'));

        $this->assertSame('fixed@example.com', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertContains('fixed@example.com', Http::recorded()->map(fn ($pair) => $pair[0]['to'][0]['email'] ?? null)->all());
    }

    private function unverified(): User
    {
        return User::create(['name' => 'Ali', 'email' => 'ali@example.com', 'password' => 'password123', 'role' => 'customer'])->fresh();
    }

    // The verification links found in the emails sent so far.
    private function links(): array
    {
        return Http::recorded()
            ->map(fn ($pair) => preg_match('/href="([^"]*verify-email[^"]*)"/', $pair[0]['htmlContent'] ?? '', $match) ? html_entity_decode($match[1]) : null)
            ->filter()->values()->all();
    }
}
