<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends text messages through Twilio. The "log" driver only writes the message to the log
 * and is refused in production, so real customers always get a real SMS.
 */
class SmsService
{
    public function driver(): string
    {
        return (string) config('services.sms.driver', 'twilio');
    }

    public function isConfigured(): bool
    {
        if ($this->driver() === 'log') {
            return !app()->environment('production');
        }

        return config('services.sms.twilio.sid')
            && config('services.sms.twilio.token')
            && (config('services.sms.twilio.from') || config('services.sms.twilio.messaging_service_sid'));
    }

    public function send(string $to, string $message): bool
    {
        if (!$this->isConfigured()) {
            Log::error('SMS could not be sent: the SMS provider is not configured.', ['driver' => $this->driver()]);
            return false;
        }

        if ($this->driver() === 'log') {
            Log::info('SMS (log driver, not delivered)', ['to' => $to, 'message' => $message]);
            return true;
        }

        return $this->sendWithTwilio($to, $message);
    }

    private function sendWithTwilio(string $to, string $message): bool
    {
        $sid = (string) config('services.sms.twilio.sid');
        $payload = ['To' => $to, 'Body' => $message];

        if ($service = config('services.sms.twilio.messaging_service_sid')) {
            $payload['MessagingServiceSid'] = $service;
        } else {
            $payload['From'] = config('services.sms.twilio.from');
        }

        try {
            $response = Http::asForm()
                ->timeout(15)
                ->withBasicAuth($sid, (string) config('services.sms.twilio.token'))
                ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", $payload);
        } catch (\Throwable $exception) {
            Log::error('Twilio SMS request failed.', ['error' => $exception->getMessage()]);
            return false;
        }

        if (!$response->successful()) {
            Log::error('Twilio rejected the SMS.', [
                'http_status' => $response->status(),
                'code' => $response->json('code'),
                'message' => $response->json('message'),
            ]);
            return false;
        }

        return true;
    }
}
