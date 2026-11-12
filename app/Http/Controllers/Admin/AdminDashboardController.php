<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;
use App\Models\Product;
use App\Models\Category;
use App\Models\User;
use App\Models\Order;
use App\Models\ContactMessage;
use Throwable;

class AdminDashboardController extends Controller {
    public function index(): View {
        $stats = [
            'products' => 0,
            'categories' => 0,
            'customers' => 0,
            'orders' => 0,
            'pending' => 0,
            'completed' => 0,
            'total_sales' => 0.0,
            'unread_messages' => 0,
        ];

        $statusCounts = [
            'Pending' => 0,
            'Confirmed' => 0,
            'Preparing' => 0,
            'Processing' => 0,
            'Shipped' => 0,
            'Delivered' => 0,
            'Cancelled' => 0,
        ];

        $recentOrders = collect();
        $recentMessages = collect();
        $dbAvailable = false;

        try {
            $stats['products'] = Product::count();
            $stats['categories'] = Category::count();
            $stats['customers'] = User::where('role', 'customer')->count();
            $stats['orders'] = Order::count();
            $stats['pending'] = Order::where('status', 'Pending')->count();
            $stats['completed'] = Order::whereIn('status', ['Delivered', 'Confirmed'])->count();
            $stats['total_sales'] = (float)Order::where('status', '!=', 'Cancelled')->sum('total');
            $stats['unread_messages'] = ContactMessage::unread()->count();

            foreach ($statusCounts as $st => $cnt) {
                $statusCounts[$st] = Order::where('status', $st)->count();
            }

            $recentOrders = Order::with('details')->orderByDesc('order_date')->take(6)->get();
            $recentMessages = ContactMessage::orderByDesc('created_at')->take(4)->get();
            $dbAvailable = true;
        } catch (Throwable $e) {}

        return view('admin.dashboard', [
            'adminTitle' => 'Dashboard Overview',
            'stats' => $stats,
            'statusCounts' => $statusCounts,
            'recentOrders' => $recentOrders,
            'recentMessages' => $recentMessages,
            'dbAvailable' => $dbAvailable,
        ]);
    }
}
