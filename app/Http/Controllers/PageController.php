<?php
namespace App\Http\Controllers;
use Illuminate\View\View;
class PageController extends Controller {
 private function page(string $view,string $title,array $data=[]): View { return view($view,array_merge(['pageTitle'=>$title],$data)); }
 private function catalog(): array { return require app_path('Support/catalog.php'); }
 public function home(): View { return $this->page('pages.home','Home',['catalog'=>$this->catalog()]); }
 public function about(): View { return $this->page('pages.about','About Us'); }
 public function shop(): View { return $this->page('pages.shop','Shop',['catalog'=>$this->catalog()]); }
 public function productDetails(): View { return $this->page('pages.product-details','Product Details'); }
 public function cart(): View { return $this->page('pages.cart','Shopping Cart'); }
 public function checkout(): View { return $this->page('pages.checkout','Checkout'); }
 public function login(): View { return $this->page('pages.login','Login'); }
 public function register(): View { return $this->page('pages.register','Register'); }
 public function contact(): View { return $this->page('pages.contact','Contact Us'); }
 public function confirmation(): View { return $this->page('pages.order-confirmation','Order Confirmation'); }
 public function account(): View { return $this->page('pages.my-account','My Account'); }
 public function orders(): View { return $this->page('pages.my-orders','My Orders'); }
}
