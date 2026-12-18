<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends transactional emails through the Brevo HTTP API (v3/smtp/email).
 * If Brevo is not configured, nothing is sent and the site keeps working.
 */
class BrevoMailer
{
    private const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    public function isConfigured(): bool
    {
        return filled(config('services.brevo.api_key')) && filled(config('services.brevo.sender_email'));
    }

    /**
     * Render a Blade email view and send it to one recipient.
     */
    public function send(?string $toEmail, ?string $toName, string $subject, string $view, array $data = [], ?string $replyTo = null): bool
    {
        if (blank($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if (!$this->isConfigured()) {
            Log::info('Brevo email skipped (BREVO_API_KEY or BREVO_SENDER_EMAIL missing)', ['subject' => $subject, 'to' => $toEmail]);
            return false;
        }

        try {
            $html = view($view, $data + ['subject' => $subject])->render();

            $payload = [
                'sender' => [
                    'email' => config('services.brevo.sender_email'),
                    'name' => config('services.brevo.sender_name'),
                ],
                'to' => [array_filter(['email' => $toEmail, 'name' => $toName ?: null])],
                'subject' => $subject,
                'htmlContent' => $html,
            ];

            if ($replyTo) {
                $payload['replyTo'] = ['email' => $replyTo];
            }

            $response = Http::withHeaders([
                'api-key' => config('services.brevo.api_key'),
                'accept' => 'application/json',
            ])->timeout(10)->post(self::ENDPOINT, $payload);

            if ($response->failed()) {
                Log::warning('Brevo email failed', [
                    'subject' => $subject,
                    'to' => $toEmail,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('Brevo email error', ['subject' => $subject, 'to' => $toEmail, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Brevo accepts a send request first and blocks undeliverable addresses afterwards.
     * Returns a short reason when the latest email to this address was blocked or bounced.
     */
    public function deliveryProblem(string $email): ?string
    {
        if (!$this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::withHeaders(['api-key' => config('services.brevo.api_key'), 'accept' => 'application/json'])
                ->timeout(5)
                ->get('https://api.brevo.com/v3/smtp/statistics/events', ['email' => $email, 'days' => 1, 'limit' => 10, 'sort' => 'desc']);

            foreach ($response->json('events') ?? [] as $event) {
                // Newest first: stop at the first clear result.
                if (in_array($event['event'], ['delivered', 'opened', 'clicks'], true)) {
                    return null;
                }
                if (in_array($event['event'], ['blocked', 'hardBounces', 'invalid', 'error'], true)) {
                    return $event['event'];
                }
            }
        } catch (Throwable $e) {
            // The page works without this check.
        }

        return null;
    }

    /**
     * Admin inbox: BREVO_ADMIN_EMAIL, or the first admin account as a fallback.
     */
    public function adminEmail(): ?string
    {
        $configured = config('services.brevo.admin_email');
        if (filled($configured)) {
            return $configured;
        }

        try {
            return User::where('role', 'admin')->orderBy('user_id')->value('email');
        } catch (Throwable $e) {
            return null;
        }
    }

    public function sendToAdmin(string $subject, string $view, array $data = [], ?string $replyTo = null): bool
    {
        return $this->send($this->adminEmail(), 'Craveable Admin', $subject, $view, $data, $replyTo);
    }
}
