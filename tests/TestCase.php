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
            DB::table('Order Details')->delete();
            DB::table('Cart')->delete();
            DB::table('Orders')->delete();
            DB::table('Users')->delete();
        } catch (\Throwable $e) {
            // Ignore if tables are not yet ready
        }
    }
}
