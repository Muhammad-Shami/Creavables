<?php

namespace App\Console\Commands;

use App\Models\WhatsAppSubscriber;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;

class SendWhatsAppGreetings extends Command
{
    protected $signature = 'whatsapp:send-greetings';

    protected $description = "Send today's birthday and anniversary offers on WhatsApp";

    private const GREETINGS = [
        'birthday' => 'happy birthday from Craveable! Celebrate with something sweet from our shop.',
        'anniversary' => 'happy anniversary from Craveable! Make your day sweeter with a treat from our shop.',
    ];

    public function handle(WhatsAppService $whatsApp): int
    {
        $today = now('Asia/Karachi');
        $sent = 0;

        foreach (self::GREETINGS as $occasion => $message) {
            $due = WhatsAppSubscriber::whereMonth($occasion, $today->month)
                ->whereDay($occasion, $today->day)
                // Only once a year, even if the command runs twice.
                ->where(fn ($query) => $query->whereNull("{$occasion}_sent_year")->orWhere("{$occasion}_sent_year", '<', $today->year))
                ->get();

            foreach ($due as $subscriber) {
                if ($whatsApp->sendOffer($subscriber, $message)) {
                    $subscriber->update(["{$occasion}_sent_year" => $today->year]);
                    $sent++;
                }
            }
        }

        $this->info("Sent {$sent} greeting(s).");

        return self::SUCCESS;
    }
}
