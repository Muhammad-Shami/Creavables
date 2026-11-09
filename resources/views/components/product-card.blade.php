<div class="col-12 col-sm-6 col-lg-4"><article class="product-card h-100">
<a class="product-image-wrap" href="{{ route('product-details') }}"><img src="{{ $productImage }}" alt="{{ $productName }}" loading="lazy"><span class="product-tag">{{ $productCategory }}</span></a>
<div class="product-card-body"><div><h3>{{ $productName }}</h3><p class="product-note">Freshly made with love</p></div><div class="d-flex justify-content-between align-items-center mt-3"><strong class="product-price">Rs. {{ number_format((float)$productPrice) }}</strong><a class="round-link" href="{{ route('product-details') }}" aria-label="View {{ $productName }}"><i class="bi bi-arrow-up-right"></i></a></div></div>
</article></div>
