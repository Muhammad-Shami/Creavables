<?php
namespace Tests\Feature;
use Tests\TestCase;
class PagesTest extends TestCase {
 public function test_customer_pages_are_routable(): void {
  foreach(['/','/about','/shop','/product-details','/cart','/checkout','/login','/register','/contact','/order-confirmation','/my-account','/my-orders'] as $uri) $this->get($uri)->assertOk();
 }
 public function test_admin_pages_are_routable_without_claiming_authentication(): void {
  foreach(['/admin/login','/admin/dashboard','/admin/products','/admin/add-product','/admin/edit-product','/admin/orders','/admin/customers'] as $uri) $this->get($uri)->assertOk();
 }
}
