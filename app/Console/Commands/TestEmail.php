<?php

namespace App\Console\Commands;

use App\Services\BrevoMailer;
use Illuminate\Console\Command;

class TestEmail extends Command
{
    protected $signature = 'app:test-email {email : Address to send the test email to}';

    protected $description = 'Send a test email through Brevo to check the BREVO_* settings';

    public function handle(BrevoMailer $mailer): int
    {
        if (!$mailer->isConfigured()) {
            $this->error('Brevo is not configured. Set BREVO_API_KEY and BREVO_SENDER_EMAIL in .env, then run php artisan config:clear.');
            return self::FAILURE;
        }

        $sent = $mailer->send($this->argument('email'), null, 'Craveable test email', 'emails.test');

        if (!$sent) {
            $this->error('Brevo rejected the email. Check storage/logs/laravel.log for the reason.');
            return self::FAILURE;
        }

        $this->info('Test email sent to ' . $this->argument('email') . '.');
        return self::SUCCESS;
    }
}
