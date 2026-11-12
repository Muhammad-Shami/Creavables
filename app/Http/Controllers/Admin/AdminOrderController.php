<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\Order;
use Throwable;

class AdminOrderController extends Controller {
    public function index(Request $request): View {
        $search = $request->query('search');
        $status = $request->query('status');

        $orders = new LengthAwarePaginator([], 0, 10);
        $statuses = ['Pending', 'Confirmed', 'Preparing', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

        try {
            $query = Order::with('details')->orderByDesc('order_date');

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    if (is_numeric($search)) {
                        $q->where('order_id', $search);
                    }
                    $q->orWhere('customer_name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('city', 'like', "%{$search}%");
                });
            }

            if (!empty($status)) {
                $query->where('status', $status);
            }

            $orders = $query->paginate(10)->withQueryString();
        } catch (Throwable $e) {}

        return view('admin.orders', [
            'adminTitle' => 'Order Management',
            'orders' => $orders,
            'statuses' => $statuses,
            'currentStatus' => $status,
            'search' => $search
        ]);
    }

    public function show($id): View {
        $order = Order::with(['details.product.category', 'user'])->findOrFail($id);
        $statuses = ['Pending', 'Confirmed', 'Preparing', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

        return view('admin.orders.show', [
            'adminTitle' => "Order #{$order->order_id} Details",
            'order' => $order,
            'statuses' => $statuses
        ]);
    }

    public function updateStatus(Request $request, $id): RedirectResponse {
        $order = Order::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|string|in:Pending,Confirmed,Preparing,Processing,Shipped,Delivered,Cancelled',
        ]);

        $oldStatus = $order->status;
        $order->update([
            'status' => $validated['status']
        ]);

        return back()->with('success', "Order #{$order->order_id} status updated from '{$oldStatus}' to '{$order->status}'.");
    }
}
