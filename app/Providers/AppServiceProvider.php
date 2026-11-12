<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Pagination\Paginator;
use App\Models\ContactMessage;

class AppServiceProvider extends ServiceProvider {
    public function register(): void {}

    public function boot(): void {
        Paginator::useBootstrapFive();

        View::composer('layouts.admin', function ($view) {
            $unreadCount = 0;
            try {
                $unreadCount = ContactMessage::where('is_read', false)->count();
            } catch (\Throwable $e) {
                $unreadCount = 0;
            }
            $view->with('unreadContactCount', $unreadCount);
        });
    }
}
