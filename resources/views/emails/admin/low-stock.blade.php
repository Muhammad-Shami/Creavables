@extends('emails.layout')
@section('badge', 'Admin')
@section('heading', 'Low stock: ' . $product->name)
@section('content')
    <p style="margin:0 0 12px;">
        @if($stock <= 0)
            <strong style="color:#bd5c5c;">{{ $product->name }} is now out of stock.</strong> Customers can't order it until you restock.
        @else
            <strong>{{ $product->name }}</strong> is running low with only <strong>{{ $stock }}</strong> left.
        @endif
    </p>
    @include('emails.partials.details', ['rows' => [
        'Product' => $product->name,
        'Stock left' => (string) $stock,
        'Alert level' => $threshold . ' or fewer',
        'Price' => 'Rs. ' . number_format((float) $product->price, 2),
    ]])
    @include('emails.partials.button', ['url' => $adminUrl, 'label' => 'Update stock'])
@endsection
