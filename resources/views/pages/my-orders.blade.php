@extends('layouts.app')
@section('content')
@include('components.page-hero',['eyebrow'=>'A LITTLE LOOK BACK','heading'=>'My Orders','subheading'=>'Keep track of your sweet orders.'])
<main class="section-pad"><div class="container"><div class="starter-table table-responsive"><table class="table align-middle"><thead><tr><th>Order ID</th><th>Order Date</th><th>Products</th><th>Total</th><th>Status</th></tr></thead><tbody><tr><td colspan="5" class="text-center py-5"><i class="bi bi-receipt empty-table-icon"></i><h3 class="mt-3">No orders to show yet</h3><p class="text-muted">Your order history will appear here once connected.</p><a href="{{ route('shop') }}" class="btn btn-primary-custom">Explore Desserts</a></td></tr></tbody></table></div></div></main>
@endsection
