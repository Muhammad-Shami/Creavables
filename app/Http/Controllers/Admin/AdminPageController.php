<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Throwable;
class AdminPageController extends Controller {
 public function login(): View { return view('admin.login',['adminTitle'=>'Admin Login']); }
 public function dashboard(): View {
  $stats=['products'=>0,'customers'=>0,'orders'=>0,'pending'=>0]; $recentOrders=collect(); $dbAvailable=false;
  try {
   $stats['products']=DB::table('Products')->count();
   $stats['customers']=DB::table('Users')->where('role','customer')->count();
   $stats['orders']=DB::table('Orders')->count();
   $stats['pending']=DB::table('Orders')->where('status','Pending')->count();
   $recentOrders=DB::table('Orders')->select('order_id','customer_name','total','status','order_date')->orderByDesc('order_date')->limit(5)->get();
   $dbAvailable=true;
  } catch (Throwable $e) { /* Original dashboard displayed an unavailable-database notice. */ }
  return view('admin.dashboard',compact('stats','recentOrders','dbAvailable')+['adminTitle'=>'Dashboard']);
 }
 public function products(): View { return view('admin.products',['adminTitle'=>'Products']); }
 public function addProduct(): View { return view('admin.add-product',['adminTitle'=>'Add Product']); }
 public function editProduct(): View { return view('admin.edit-product',['adminTitle'=>'Edit Product']); }
 public function orders(): View { return view('admin.orders',['adminTitle'=>'Orders']); }
 public function customers(): View { return view('admin.customers',['adminTitle'=>'Customers']); }
}
