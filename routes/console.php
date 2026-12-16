<?php

use Illuminate\Support\Facades\Schedule;

// Birthday and anniversary WhatsApp offers, every morning.
Schedule::command('whatsapp:send-greetings')->dailyAt('10:00')->timezone('Asia/Karachi');
