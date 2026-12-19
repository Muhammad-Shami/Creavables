{{-- Price and stock fields shared by Add Product and Edit Product, checked in the browser and again on the server. --}}
@php
    $minStock = $minStock ?? 0;
    $stockHelp = $minStock > 0
        ? 'Enter the number of units available. A new product needs at least 1.'
        : 'Update the number of units available. 0 means out of stock.';
@endphp

<div class="col-md-6">
    <label class="form-label" for="price">Price (PKR)</label>
    <input type="text" id="price" name="price"
           class="form-control @error('price') is-invalid @enderror"
           value="{{ old('price', $product->price ?? '') }}"
           inputmode="decimal" autocomplete="off" required
           data-number="price"
           aria-describedby="priceFeedback">
    <div class="invalid-feedback" id="priceFeedback">@error('price'){{ $message }}@else Enter a price greater than 0, like 1500 or 1499.50. @enderror</div>
</div>

<div class="col-md-6">
    <label class="form-label" for="stock">Available Stock Quantity</label>
    <input type="text" id="stock" name="stock"
           class="form-control @error('stock') is-invalid @enderror"
           value="{{ old('stock', $product->stock ?? '') }}"
           inputmode="numeric" autocomplete="off" required
           data-number="stock" data-min="{{ $minStock }}"
           aria-describedby="stockFeedback stockHelp">
    <div class="invalid-feedback" id="stockFeedback">@error('stock'){{ $message }}@else {{ $minStock > 0 ? 'Enter a whole number of at least 1.' : 'Enter a whole number, 0 or more.' }} @enderror</div>
    <small class="text-muted" id="stockHelp">{{ $stockHelp }}</small>
</div>

@once
<script>
document.addEventListener('DOMContentLoaded', () => {
    const rules = {
        price: value => {
            if (value === '') return 'Enter the product price.';
            if (!/^\d{1,7}(\.\d{1,2})?$/.test(value)) return 'Enter the price as a number, like 1500 or 1499.50 (no letters, signs or symbols).';
            if (Number(value) <= 0) return 'The price must be greater than 0.';
            return '';
        },
        stock: (value, input) => {
            const min = Number(input.dataset.min || 0);
            if (value === '') return 'Enter the stock quantity.';
            if (!/^\d{1,6}$/.test(value)) return min > 0
                ? 'Enter the stock as a whole number of at least 1 (no decimals, letters or minus sign).'
                : 'Enter the stock as a whole number, 0 or more (no decimals, letters or minus sign).';
            if (Number(value) < min) return 'A new product must have at least 1 item in stock.';
            return '';
        },
    };

    const check = input => {
        const message = rules[input.dataset.number](input.value.trim(), input);
        input.setCustomValidity(message);
        input.classList.toggle('is-invalid', message !== '');
        const feedback = document.getElementById(input.getAttribute('aria-describedby').split(' ')[0]);
        if (feedback && message) feedback.textContent = message;
        return message === '';
    };

    document.querySelectorAll('[data-number]').forEach(input => {
        const form = input.form;
        form.setAttribute('novalidate', 'novalidate');

        // Only digits (and one dot for prices) can be typed.
        input.addEventListener('keydown', event => {
            if (['e', 'E', '+', '-', ','].includes(event.key)) event.preventDefault();
            if (event.key === '.' && (input.dataset.number === 'stock' || input.value.includes('.'))) event.preventDefault();
        });
        input.addEventListener('input', () => check(input));
        input.addEventListener('blur', () => check(input));

        if (!form.dataset.numberCheck) {
            form.dataset.numberCheck = '1';
            form.addEventListener('submit', event => {
                const fields = [...form.querySelectorAll('[data-number]')];
                const valid = fields.map(check).every(Boolean);
                if (!valid || !form.checkValidity()) {
                    event.preventDefault();
                    form.classList.add('was-validated');
                    (fields.find(field => field.classList.contains('is-invalid')) || form.querySelector(':invalid'))?.focus();
                }
            });
        }
    });
});
</script>
@endonce
