<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\User;
use App\Models\Order;
use Throwable;

class AdminCustomerController extends Controller {
    public function index(Request $request): View {
        $search = $request->query('search');
        $role = $request->query('role', 'customer');

        $customers = new LengthAwarePaginator([], 0, 10);

        try {
            $query = User::withCount('orders')->latest('user_id');

            if (!empty($role)) {
                $query->where('role', $role);
            }

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                });
            }

            $customers = $query->paginate(10)->withQueryString();
        } catch (Throwable $e) {}

        return view('admin.customers', [
            'adminTitle' => 'Customer Management',
            'customers' => $customers,
            'search' => $search,
            'role' => $role
        ]);
    }

    public function show($id): View {
        $customer = User::findOrFail($id);
        $orders = collect();
        $totalSpent = 0.0;

        try {
            $orders = Order::with('details.product')
                ->where('user_id', $customer->user_id)
                ->orderByDesc('order_date')
                ->get();

            $totalSpent = (float)$orders->where('status', '!=', 'Cancelled')->sum('total');
        } catch (Throwable $e) {}

        return view('admin.customers.show', [
            'adminTitle' => "Customer Profile: {$customer->name}",
            'customer' => $customer,
            'orders' => $orders,
            'totalSpent' => $totalSpent
        ]);
    }
}
