<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate:fresh');
    }

    // Session state of a visitor who verified this phone number with an SMS code.
    protected function verifiedPhoneSession(string $phone = '03001234567'): array
    {
        return ['verified_phones' => [\App\Services\PhoneVerificationService::normalize($phone) => now()->addHour()->timestamp]];
    }
}
