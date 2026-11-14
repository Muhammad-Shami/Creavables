<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    protected static bool $migrated = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (!static::$migrated) {
            Artisan::call('migrate');
            static::$migrated = true;
        }

        try {
            DB::table('custom_cake_requests')->delete();
            DB::table('order_details')->delete();
            DB::table('contact_messages')->delete();
            DB::table('cart')->delete();
            DB::table('orders')->delete();
            DB::table('users')->delete();
        } catch (\Throwable $e) {
            // Ignore if tables are not yet ready
        }
    }
}
