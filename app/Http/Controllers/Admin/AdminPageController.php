<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminPageController extends Controller {
    public function login(): View {
        return view('admin.login', ['adminTitle' => 'Admin Login']);
    }

    public function dashboard(): View {
        return app(AdminDashboardController::class)->index();
    }

    public function products(Request $request): View {
        return app(AdminProductController::class)->index($request);
    }

    public function addProduct(): View {
        return app(AdminProductController::class)->create();
    }

    public function editProduct(Request $request, $id = null): View {
        return app(AdminProductController::class)->edit($request, $id);
    }

    public function orders(Request $request): View {
        return app(AdminOrderController::class)->index($request);
    }

    public function customers(Request $request): View {
        return app(AdminCustomerController::class)->index($request);
    }
}
