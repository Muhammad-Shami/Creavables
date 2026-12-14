<?php

namespace App\Console\Commands;

use App\Mail\AdminNotificationMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendTestEmail extends Command
{
    protected $signature = 'app:test-email {to? : Address to send the test email to (defaults to MAIL_ADMIN_ADDRESS)}';

    protected $description = 'Send a test email to check the mail (Mailtrap sandbox) settings';

    public function handle(): int
    {
        $to = $this->argument('to') ?: config('mail.admin_address');

        $this->info('Mailer: ' . config('mail.default') . ' (' . config('mail.mailers.smtp.host') . ':' . config('mail.mailers.smtp.port') . ')');

        try {
            Mail::to($to)->send(new AdminNotificationMail(
                'Test email',
                [
                    'Sent at' => now()->format('d M Y, h:i A'),
                    'Mailer' => config('mail.default'),
                    'Result' => 'If you can read this, email integration is working.',
                ],
                url('/'),
                'Open website',
            ));
        } catch (Throwable $e) {
            $this->error('Email could not be sent: ' . $e->getMessage());
            return self::FAILURE;
        }

        $this->info("Test email sent to {$to}. Check your Mailtrap sandbox inbox.");
        return self::SUCCESS;
    }
}
